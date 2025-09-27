<?php

namespace OwusuWilson\LaravelDuplicator\Services;

use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;

class ZipGenerator
{
    protected $excludePatterns;
    protected $forceInclude;
    
    public function __construct()
    {
        $this->excludePatterns = config('duplicator.exclude', []);
        $this->forceInclude = config('duplicator.force_include', []);
    }

    /**
     * Generate application package
     */
    public function generate(array $options = [])
    {
        $this->ensureOutputDirectoryExists();
        
        $filename = $this->generateFilename();
        $zipPath = $this->getOutputPath($filename);
        
        $zip = new ZipArchive();
        $result = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        
        if ($result !== TRUE) {
            throw new \Exception("Cannot create zip file: {$zipPath}. Error code: {$result}");
        }

        try {
            // Add application files
            $filesAdded = $this->addApplicationFiles($zip, $options);
            
            // Add database dump if requested
            if ($options['include_database'] ?? true) {
                $this->addDatabaseDump($zip);
            }
            
            // Create installer if requested
            if ($options['create_installer'] ?? true) {
                $this->addInstaller($zip, $options);
            }
            
        } catch (\Exception $e) {
            $zip->close();
            if (file_exists($zipPath)) {
                unlink($zipPath);
            }
            throw $e;
        }
        
        $zip->close();
        
        return [
            'filename' => $filename,
            'path' => $zipPath,
            'size' => $this->formatBytes(filesize($zipPath)),
            'files_count' => $filesAdded,
        ];
    }

    /**
     * Add application files to zip
     */
    protected function addApplicationFiles(ZipArchive $zip, array $options): int
    {
        $basePath = base_path();
        $filesAdded = 0;
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            $filePath = $file->getRealPath();
            $relativePath = $this->getRelativePath($basePath, $filePath);
            
            if ($this->shouldExcludeFile($relativePath, $options)) {
                continue;
            }

            if ($file->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                if ($zip->addFile($filePath, $relativePath)) {
                    $filesAdded++;
                }
            }
        }
        
        return $filesAdded;
    }

    /**
     * Get relative path from base path
     */
    protected function getRelativePath(string $basePath, string $filePath): string
    {
        $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $filePath);
        return str_replace('\\', '/', $relativePath);
    }

    /**
     * Add database dump to zip
     */
    protected function addDatabaseDump(ZipArchive $zip): void
    {
        try {
            $databaseAnalyzer = app(DatabaseAnalyzer::class);
            $connectionStatus = $databaseAnalyzer->getConnectionStatus();
            
            if (!$connectionStatus['connected']) {
                return; // Skip if database is not connected
            }
            
            $dumpContent = $databaseAnalyzer->generateDump();
            
            if ($dumpContent) {
                $zip->addFromString('database/dump.sql', $dumpContent);
                
                // Add database restore instructions
                $instructions = $this->generateDatabaseInstructions();
                $zip->addFromString('database/README.md', $instructions);
            }
        } catch (\Exception $e) {
            \Log::warning('Failed to generate database dump: ' . $e->getMessage());
        }
    }

    /**
     * Add installer script to zip
     */
    protected function addInstaller(ZipArchive $zip, array $options): void
    {
        try {
            $installerGenerator = app(InstallerGenerator::class);
            $installerContent = $installerGenerator->generate($options);
            
            $zip->addFromString('install.php', $installerContent);
            
            // Add installation instructions
            $readme = $this->generateInstallationReadme($options);
            $zip->addFromString('INSTALL.md', $readme);
        } catch (\Exception $e) {
            \Log::warning('Failed to generate installer: ' . $e->getMessage());
        }
    }

    /**
     * Check if file should be excluded
     */
    protected function shouldExcludeFile(string $relativePath, array $options): bool
    {
        // Check force include first
        foreach ($this->forceInclude as $pattern) {
            if ($this->matchesPattern($relativePath, $pattern)) {
                return false;
            }
        }

        // Check exclude patterns
        foreach ($this->excludePatterns as $pattern) {
            if ($this->matchesPattern($relativePath, $pattern)) {
                return true;
            }
        }

        // Option-specific exclusions
        if (!($options['include_logs'] ?? false)) {
            if (strpos($relativePath, 'storage/logs/') === 0) {
                return true;
            }
        }

        if (!($options['include_storage'] ?? true)) {
            if (strpos($relativePath, 'storage/app/') === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if path matches pattern
     */
    protected function matchesPattern(string $path, string $pattern): bool
    {
        // Convert pattern to regex
        $pattern = str_replace(['*', '?'], ['.*', '.'], $pattern);
        $pattern = '/^' . str_replace('/', '\/', $pattern) . '$/';
        
        return preg_match($pattern, $path) === 1;
    }

    /**
     * Generate unique filename
     */
    protected function generateFilename(): string
    {
        $pattern = config('duplicator.output.filename_pattern', '{app_name}_{timestamp}.zip');
        $appName = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower(config('app.name', 'laravel_app')));
        $timestamp = date('Y-m-d_H-i-s');
        
        return str_replace(
            ['{app_name}', '{timestamp}'],
            [$appName, $timestamp],
            $pattern
        );
    }

    /**
     * Get full output path
     */
    protected function getOutputPath(string $filename): string
    {
        return rtrim(config('duplicator.output.directory'), '/') . '/' . $filename;
    }

    /**
     * Ensure output directory exists
     */
    protected function ensureOutputDirectoryExists(): void
    {
        $outputDir = config('duplicator.output.directory');
        if (!is_dir($outputDir)) {
            if (!mkdir($outputDir, 0755, true)) {
                throw new \Exception("Cannot create output directory: {$outputDir}");
            }
        }
        
        if (!is_writable($outputDir)) {
            throw new \Exception("Output directory is not writable: {$outputDir}");
        }
    }

    /**
     * Generate database instructions
     */
    protected function generateDatabaseInstructions(): string
    {
        $excludedTables = implode(', ', config('duplicator.database.exclude_tables', []));
        
        return "# Database Restoration

This directory contains a database dump for your Laravel application.

## Files:
- `dump.sql` - Complete database dump including structure and data

## To restore the database:

### MySQL:
```bash
mysql -u username -p database_name < dump.sql
```

### PostgreSQL:
```bash
psql -U username -d database_name -f dump.sql
```

### SQLite:
```bash
sqlite3 database.sqlite < dump.sql
```

## Important Notes:
- Make sure to create the database before importing (except for SQLite)
- Update your `.env` file with the correct database credentials
- Run `php artisan migrate:status` to verify migrations after import

## Excluded Tables:
The following tables were excluded from the dump as they contain temporary data:
{$excludedTables}

These tables will be recreated automatically when the application runs.
";
    }

    /**
     * Generate installation readme
     */
    protected function generateInstallationReadme(array $options): string
    {
        $appName = config('app.name', 'Laravel Application');
        $includeDatabase = $options['include_database'] ?? true;
        
        $databaseSection = $includeDatabase 
            ? "Import the database:
```bash
mysql -u username -p database_name < database/dump.sql
```"
            : "Run migrations:
```bash
php artisan migrate --force
```";
        
        return "# {$appName} - Installation Guide

This package contains a complete Laravel application ready for deployment.

## Quick Installation

1. **Run the installer:**
   ```bash
   php install.php
   ```

2. **Follow the prompts** to configure your environment

## Manual Installation

If you prefer to install manually:

### 1. Extract Files
Extract all files to your web server directory.

### 2. Install Dependencies
```bash
composer install --no-dev --optimize-autoloader
```

### 3. Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` file with your database and other configuration.

### 4. Database Setup
{$databaseSection}

### 5. Storage & Cache
```bash
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 6. Set Permissions
```bash
chmod -R 755 storage bootstrap/cache
```

## Requirements
- PHP >= 8.1
- MySQL/PostgreSQL/SQLite
- Web server (Apache/Nginx)
- Composer

## Support
For issues, check the Laravel documentation: https://laravel.com/docs
";
    }

    /**
     * Format bytes to human readable format
     */
    protected function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}