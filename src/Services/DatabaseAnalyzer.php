<?php

namespace OwusuWilson\LaravelDuplicator\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\QueryException;
use Symfony\Component\Process\Process;

class DatabaseAnalyzer
{
    /**
     * Test database connection
     */
    public function testConnection(): array
    {
        try {
            DB::connection()->getPdo();
            
            return [
                'connected' => true,
                'message' => 'Database connection successful',
                'driver' => DB::connection()->getDriverName(),
                'database' => DB::connection()->getDatabaseName(),
                'host' => config('database.connections.' . config('database.default') . '.host'),
                'port' => config('database.connections.' . config('database.default') . '.port'),
            ];
        } catch (\Exception $e) {
            return [
                'connected' => false,
                'message' => 'Database connection failed: ' . $e->getMessage(),
                'driver' => config('database.default'),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get connection status
     */
    public function getConnectionStatus(): array
    {
        return $this->testConnection();
    }

    /**
     * Get database information
     */
    public function getDatabaseInfo(): array
    {
        try {
            $connection = DB::connection();
            $config = config('database.connections.' . config('database.default'));
            
            return [
                'driver' => $connection->getDriverName(),
                'database' => $connection->getDatabaseName(),
                'host' => $config['host'] ?? 'Unknown',
                'port' => $config['port'] ?? 'Unknown',
                'charset' => $config['charset'] ?? 'Unknown',
                'collation' => $config['collation'] ?? 'Unknown',
                'version' => $this->getDatabaseVersion(),
            ];
        } catch (\Exception $e) {
            return [
                'error' => 'Could not retrieve database information: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get database version
     */
    protected function getDatabaseVersion(): string
    {
        try {
            $driver = DB::connection()->getDriverName();
            
            switch ($driver) {
                case 'mysql':
                    return DB::select('SELECT VERSION() as version')[0]->version;
                case 'pgsql':
                    return DB::select('SELECT version()')[0]->version;
                case 'sqlite':
                    return DB::select('SELECT sqlite_version() as version')[0]->version;
                default:
                    return 'Unknown';
            }
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Get all database tables
     */
    public function getTables(): array
    {
        try {
            $tables = [];
            $driver = DB::connection()->getDriverName();
            
            switch ($driver) {
                case 'mysql':
                    $results = DB::select('SHOW TABLES');
                    $key = 'Tables_in_' . DB::connection()->getDatabaseName();
                    foreach ($results as $result) {
                        $tables[] = $result->$key;
                    }
                    break;
                    
                case 'pgsql':
                    $results = DB::select("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public'");
                    foreach ($results as $result) {
                        $tables[] = $result->tablename;
                    }
                    break;
                    
                case 'sqlite':
                    $results = DB::select("SELECT name FROM sqlite_master WHERE type='table'");
                    foreach ($results as $result) {
                        $tables[] = $result->name;
                    }
                    break;
            }
            
            return $tables;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get tables with detailed information
     */
    public function getTablesWithDetails(): array
    {
        try {
            $tables = [];
            $tableNames = $this->getTables();
            
            foreach ($tableNames as $tableName) {
                $tables[] = [
                    'name' => $tableName,
                    'rows' => $this->getTableRowCount($tableName),
                    'size' => $this->getTableSize($tableName),
                    'columns' => $this->getTableColumns($tableName),
                ];
            }
            
            return $tables;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get row count for a table
     */
    protected function getTableRowCount(string $tableName): int
    {
        try {
            return DB::table($tableName)->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Get table size (approximation)
     */
    protected function getTableSize(string $tableName): string
    {
        try {
            $driver = DB::connection()->getDriverName();
            
            if ($driver === 'mysql') {
                $result = DB::select("
                    SELECT ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb
                    FROM information_schema.TABLES 
                    WHERE table_schema = DATABASE() 
                    AND table_name = ?
                ", [$tableName]);
                
                return ($result[0]->size_mb ?? 0) . ' MB';
            }
            
            return 'Unknown';
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Get table columns
     */
    protected function getTableColumns(string $tableName): array
    {
        try {
            return Schema::getColumnListing($tableName);
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Get migration status
     */
    public function getMigrations(): array
    {
        try {
            $migrations = [];
            
            // Check if migrations table exists
            if (Schema::hasTable('migrations')) {
                $results = DB::table('migrations')
                    ->orderBy('batch')
                    ->orderBy('migration')
                    ->get();
                
                foreach ($results as $migration) {
                    $migrations[] = [
                        'migration' => $migration->migration,
                        'batch' => $migration->batch,
                    ];
                }
            }
            
            return $migrations;
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Generate database dump
     */
    public function generateDump(): ?string
    {
        try {
            $driver = DB::connection()->getDriverName();
            $config = config('database.connections.' . config('database.default'));
            
            switch ($driver) {
                case 'mysql':
                    return $this->generateMySQLDump($config);
                case 'pgsql':
                    return $this->generatePostgreSQLDump($config);
                case 'sqlite':
                    return $this->generateSQLiteDump($config);
                default:
                    throw new \Exception('Unsupported database driver: ' . $driver);
            }
        } catch (\Exception $e) {
            \Log::error('Database dump failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate MySQL dump
     */
    protected function generateMySQLDump(array $config): string
    {
        $command = [
            'mysqldump',
            '--host=' . $config['host'],
            '--port=' . $config['port'],
            '--user=' . $config['username'],
            '--password=' . $config['password'],
            '--single-transaction',
            '--routines',
            '--triggers',
        ];

        // Exclude certain tables
        $excludeTables = config('duplicator.database.exclude_tables', []);
        foreach ($excludeTables as $table) {
            $command[] = '--ignore-table=' . $config['database'] . '.' . $table;
        }

        $command[] = $config['database'];

        $process = new Process($command);
        $process->setTimeout(300); // 5 minutes timeout
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception('MySQL dump failed: ' . $process->getErrorOutput());
        }

        return $process->getOutput();
    }

    /**
     * Generate PostgreSQL dump
     */
    protected function generatePostgreSQLDump(array $config): string
    {
        $command = [
            'pg_dump',
            '--host=' . $config['host'],
            '--port=' . $config['port'],
            '--username=' . $config['username'],
            '--dbname=' . $config['database'],
            '--no-password',
            '--verbose',
            '--clean',
            '--no-acl',
            '--no-owner',
        ];

        // Set password via environment variable
        $env = ['PGPASSWORD' => $config['password']];

        $process = new Process($command);
        $process->setTimeout(300);
        $process->setEnv($env);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception('PostgreSQL dump failed: ' . $process->getErrorOutput());
        }

        return $process->getOutput();
    }

    /**
     * Generate SQLite dump
     */
    protected function generateSQLiteDump(array $config): string
    {
        $dbPath = $config['database'];
        
        if (!file_exists($dbPath)) {
            throw new \Exception('SQLite database file not found: ' . $dbPath);
        }

        $command = ['sqlite3', $dbPath, '.dump'];

        $process = new Process($command);
        $process->setTimeout(300);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new \Exception('SQLite dump failed: ' . $process->getErrorOutput());
        }

        return $process->getOutput();
    }
}