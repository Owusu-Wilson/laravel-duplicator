<?php

namespace OwusuWilson\LaravelDuplicator;

use OwusuWilson\LaravelDuplicator\Services\ZipGenerator;
use OwusuWilson\LaravelDuplicator\Services\DatabaseAnalyzer;
use OwusuWilson\LaravelDuplicator\Services\PackageAnalyzer;
use OwusuWilson\LaravelDuplicator\Services\ConfigAnalyzer;
use OwusuWilson\LaravelDuplicator\Services\InstallerGenerator;

class DuplicatorManager
{
    protected $zipGenerator;
    protected $databaseAnalyzer;
    protected $packageAnalyzer;
    protected $configAnalyzer;
    protected $installerGenerator;

    public function __construct()
    {
        $this->zipGenerator = new ZipGenerator();
        $this->databaseAnalyzer = new DatabaseAnalyzer();
        $this->packageAnalyzer = new PackageAnalyzer();
        $this->configAnalyzer = new ConfigAnalyzer();
        $this->installerGenerator = new InstallerGenerator();
    }

    /**
     * Generate a complete application package
     */
    public function generatePackage(array $options = [])
    {
        $defaultOptions = [
            'include_database' => true,
            'include_storage' => true,
            'include_logs' => false,
            'create_installer' => true,
            'exclude_patterns' => config('duplicator.exclude', []),
        ];

        $options = array_merge($defaultOptions, $options);

        return $this->zipGenerator->generate($options);
    }

    /**
     * Get application status overview
     */
    public function getApplicationStatus()
    {
        return [
            'app' => [
                'name' => config('app.name'),
                'version' => $this->getAppVersion(),
                'environment' => app()->environment(),
                'debug' => config('app.debug'),
                'size' => $this->getApplicationSize(),
            ],
            'system' => [
                'laravel_version' => app()->version(),
                'php_version' => PHP_VERSION,
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
            ],
            'database' => $this->databaseAnalyzer->getConnectionStatus(),
            'packages' => [
                'total' => $this->packageAnalyzer->getTotalPackages(),
                'outdated' => $this->packageAnalyzer->getOutdatedCount(),
            ],
        ];
    }

    /**
     * Validate system requirements for packaging
     */
    public function validateSystemRequirements()
    {
        $requirements = [];

        // Check if ZipArchive is available
        $requirements['zip_extension'] = [
            'name' => 'ZIP Extension',
            'status' => extension_loaded('zip'),
            'message' => extension_loaded('zip') ? 'Available' : 'ZIP extension is required for packaging',
            'required' => true,
        ];

        // Check memory limit
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        $requirements['memory_limit'] = [
            'name' => 'Memory Limit',
            'status' => $memoryLimit >= 128 * 1024 * 1024, // 128MB minimum
            'message' => 'Current: ' . ini_get('memory_limit') . ' (Recommended: 256M or higher)',
            'required' => false,
        ];

        // Check execution time
        $maxExecTime = (int) ini_get('max_execution_time');
        $requirements['execution_time'] = [
            'name' => 'Max Execution Time',
            'status' => $maxExecTime === 0 || $maxExecTime >= 300, // 5 minutes minimum
            'message' => $maxExecTime === 0 ? 'Unlimited' : $maxExecTime . ' seconds (Recommended: 300+ seconds)',
            'required' => false,
        ];

        // Check write permissions
        $outputDir = config('duplicator.output.directory');
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }
        $requirements['write_permissions'] = [
            'name' => 'Output Directory Writable',
            'status' => is_writable($outputDir),
            'message' => is_writable($outputDir) ? 'Writable' : 'Output directory is not writable: ' . $outputDir,
            'required' => true,
        ];

        return $requirements;
    }

    /**
     * Get recent packages
     */
    public function getRecentPackages($limit = 5)
    {
        $outputDir = config('duplicator.output.directory');
        
        if (!is_dir($outputDir)) {
            return [];
        }

        $files = glob($outputDir . '/*.zip');
        
        // Sort by modification time (newest first)
        usort($files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });

        $packages = [];
        foreach (array_slice($files, 0, $limit) as $file) {
            $packages[] = [
                'filename' => basename($file),
                'size' => $this->formatBytes(filesize($file)),
                'created_at' => date('Y-m-d H:i:s', filemtime($file)),
                'path' => $file,
            ];
        }

        return $packages;
    }

    /**
     * Clean up old packages
     */
    public function cleanupOldPackages($keepCount = 5)
    {
        $packages = $this->getRecentPackages(100); // Get more than we need
        
        if (count($packages) <= $keepCount) {
            return 0; // Nothing to clean up
        }

        $toDelete = array_slice($packages, $keepCount);
        $deletedCount = 0;

        foreach ($toDelete as $package) {
            if (file_exists($package['path']) && unlink($package['path'])) {
                $deletedCount++;
            }
        }

        return $deletedCount;
    }

    /**
     * Get application version from composer.json
     */
    protected function getAppVersion()
    {
        $composerPath = base_path('composer.json');
        if (file_exists($composerPath)) {
            $composer = json_decode(file_get_contents($composerPath), true);
            return $composer['version'] ?? '1.0.0';
        }
        return '1.0.0';
    }

    /**
     * Get total application size
     */
    protected function getApplicationSize()
    {
        $size = 0;
        $excludePatterns = config('duplicator.exclude', []);
        
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(base_path(), \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $relativePath = str_replace(base_path() . '/', '', $file->getPathname());
            
            // Skip excluded paths
            $skip = false;
            foreach ($excludePatterns as $pattern) {
                if (strpos($relativePath, $pattern) === 0) {
                    $skip = true;
                    break;
                }
            }
            
            if (!$skip && $file->isFile()) {
                $size += $file->getSize();
            }
        }

        return $this->formatBytes($size);
    }

    /**
     * Format bytes to human readable format
     */
    protected function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Parse memory limit string to bytes
     */
    protected function parseMemoryLimit($memoryLimit)
    {
        if ($memoryLimit === '-1') {
            return PHP_INT_MAX;
        }

        $memoryLimit = trim($memoryLimit);
        $last = strtolower($memoryLimit[strlen($memoryLimit) - 1]);
        $value = (int) $memoryLimit;

        switch ($last) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }

        return $value;
    }
}