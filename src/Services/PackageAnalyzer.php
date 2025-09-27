<?php

namespace OwusuWilson\LaravelDuplicator\Services;

use Symfony\Component\Process\Process;

class PackageAnalyzer
{
    protected $composerPath;
    protected $composerLockPath;
    protected $vendorPath;

    public function __construct()
    {
        $this->composerPath = base_path('composer.json');
        $this->composerLockPath = base_path('composer.lock');
        $this->vendorPath = base_path('vendor');
    }

    /**
     * Get composer.json information
     */
    public function getComposerInfo(): array
    {
        if (!file_exists($this->composerPath)) {
            return ['error' => 'composer.json not found'];
        }

        $composer = json_decode(file_get_contents($this->composerPath), true);
        
        return [
            'name' => $composer['name'] ?? 'Unknown',
            'description' => $composer['description'] ?? 'No description',
            'type' => $composer['type'] ?? 'project',
            'license' => $composer['license'] ?? 'Not specified',
            'version' => $composer['version'] ?? '1.0.0',
            'php_requirement' => $composer['require']['php'] ?? 'Not specified',
            'laravel_requirement' => $composer['require']['laravel/framework'] ?? 'Not specified',
            'keywords' => $composer['keywords'] ?? [],
            'authors' => $composer['authors'] ?? [],
        ];
    }

    /**
     * Get production packages
     */
    public function getPackages(): array
    {
        if (!file_exists($this->composerPath)) {
            return [];
        }

        $composer = json_decode(file_get_contents($this->composerPath), true);
        $packages = [];

        foreach ($composer['require'] ?? [] as $name => $version) {
            if ($name === 'php') continue;
            
            $packages[] = [
                'name' => $name,
                'version' => $version,
                'installed_version' => $this->getInstalledVersion($name),
                'type' => $this->getPackageType($name),
                'description' => $this->getPackageDescription($name),
                'size' => $this->getPackageSize($name),
            ];
        }

        return $packages;
    }

    /**
     * Get development packages
     */
    public function getDevPackages(): array
    {
        if (!file_exists($this->composerPath)) {
            return [];
        }

        $composer = json_decode(file_get_contents($this->composerPath), true);
        $packages = [];

        foreach ($composer['require-dev'] ?? [] as $name => $version) {
            $packages[] = [
                'name' => $name,
                'version' => $version,
                'installed_version' => $this->getInstalledVersion($name),
                'type' => $this->getPackageType($name),
                'description' => $this->getPackageDescription($name),
                'size' => $this->getPackageSize($name),
            ];
        }

        return $packages;
    }

    /**
     * Get packages summary
     */
    public function getPackagesSummary(): array
    {
        $composer = json_decode(file_get_contents($this->composerPath), true);
        
        $prodCount = count($composer['require'] ?? []) - 1; // Exclude PHP
        $devCount = count($composer['require-dev'] ?? []);
        $totalSize = $this->getTotalVendorSize();

        return [
            'total_packages' => $prodCount + $devCount,
            'production_packages' => $prodCount,
            'development_packages' => $devCount,
            'vendor_size' => $this->formatBytes($totalSize),
            'composer_lock_exists' => file_exists($this->composerLockPath),
            'last_update' => file_exists($this->composerLockPath) ? 
                date('Y-m-d H:i:s', filemtime($this->composerLockPath)) : 'Never',
        ];
    }

    /**
     * Get total number of packages
     */
    public function getTotalPackages(): int
    {
        $summary = $this->getPackagesSummary();
        return $summary['total_packages'];
    }

    /**
     * Get autoload information
     */
    public function getAutoloadInfo(): array
    {
        if (!file_exists($this->composerPath)) {
            return [];
        }

        $composer = json_decode(file_get_contents($this->composerPath), true);
        
        return [
            'psr4' => $composer['autoload']['psr-4'] ?? [],
            'psr0' => $composer['autoload']['psr-0'] ?? [],
            'classmap' => $composer['autoload']['classmap'] ?? [],
            'files' => $composer['autoload']['files'] ?? [],
            'psr4_dev' => $composer['autoload-dev']['psr-4'] ?? [],
            'classmap_dev' => $composer['autoload-dev']['classmap'] ?? [],
        ];
    }

    /**
     * Get composer scripts
     */
    public function getScripts(): array
    {
        if (!file_exists($this->composerPath)) {
            return [];
        }

        $composer = json_decode(file_get_contents($this->composerPath), true);
        return $composer['scripts'] ?? [];
    }

    /**
     * Check for security vulnerabilities
     */
    public function checkSecurity(): array
    {
        try {
            // Try using composer audit (Composer 2.4+)
            $process = new Process(['composer', 'audit', '--format=json']);
            $process->setWorkingDirectory(base_path());
            $process->run();

            if ($process->isSuccessful()) {
                $result = json_decode($process->getOutput(), true);
                return [
                    'vulnerabilities' => $result['advisories'] ?? [],
                    'total_vulnerabilities' => count($result['advisories'] ?? []),
                    'method' => 'composer audit'
                ];
            }
        } catch (\Exception $e) {
            // Fallback - just return empty for now
            return [
                'vulnerabilities' => [],
                'total_vulnerabilities' => 0,
                'method' => 'none',
                'error' => 'Security checking not available'
            ];
        }

        return [
            'vulnerabilities' => [],
            'total_vulnerabilities' => 0,
            'method' => 'none'
        ];
    }

    /**
     * Get outdated packages
     */
    public function getOutdatedPackages(): array
    {
        try {
            $process = new Process(['composer', 'outdated', '--format=json']);
            $process->setWorkingDirectory(base_path());
            $process->setTimeout(30);
            $process->run();

            if ($process->isSuccessful()) {
                $result = json_decode($process->getOutput(), true);
                return $result['installed'] ?? [];
            }
        } catch (\Exception $e) {
            return [];
        }

        return [];
    }

    /**
     * Get outdated packages count
     */
    public function getOutdatedCount(): int
    {
        return count($this->getOutdatedPackages());
    }

    /**
     * Get license information for packages
     */
    public function getLicenseInfo(): array
    {
        try {
            $process = new Process(['composer', 'licenses', '--format=json']);
            $process->setWorkingDirectory(base_path());
            $process->setTimeout(30);
            $process->run();

            if ($process->isSuccessful()) {
                $result = json_decode($process->getOutput(), true);
                return $result['dependencies'] ?? [];
            }
        } catch (\Exception $e) {
            return [];
        }

        return [];
    }

    /**
     * Get package sizes
     */
    public function getPackageSizes(): array
    {
        $packages = [];
        
        if (!is_dir($this->vendorPath)) {
            return [];
        }

        $vendorDirs = scandir($this->vendorPath);
        foreach ($vendorDirs as $vendor) {
            if ($vendor === '.' || $vendor === '..' || !is_dir($this->vendorPath . '/' . $vendor)) {
                continue;
            }

            $vendorPath = $this->vendorPath . '/' . $vendor;
            $packageDirs = scandir($vendorPath);
            
            foreach ($packageDirs as $package) {
                if ($package === '.' || $package === '..' || !is_dir($vendorPath . '/' . $package)) {
                    continue;
                }

                $packagePath = $vendorPath . '/' . $package;
                $packageName = $vendor . '/' . $package;
                $size = $this->getDirectorySize($packagePath);

                $packages[] = [
                    'name' => $packageName,
                    'size' => $size,
                    'formatted_size' => $this->formatBytes($size),
                    'path' => $packagePath,
                ];
            }
        }

        // Sort by size (largest first)
        usort($packages, function($a, $b) {
            return $b['size'] - $a['size'];
        });

        return array_slice($packages, 0, 20); // Return top 20 largest
    }

    /**
     * Get dependency tree
     */
    public function getDependencyTree(): array
    {
        try {
            $process = new Process(['composer', 'show', '--tree']);
            $process->setWorkingDirectory(base_path());
            $process->setTimeout(30);
            $process->run();

            if ($process->isSuccessful()) {
                return [
                    'tree' => $process->getOutput(),
                    'available' => true
                ];
            }
        } catch (\Exception $e) {
            return ['available' => false, 'error' => $e->getMessage()];
        }

        return ['available' => false];
    }

    /**
     * Get installed version of a package
     */
    protected function getInstalledVersion(string $packageName): string
    {
        if (!file_exists($this->composerLockPath)) {
            return 'Unknown';
        }

        $lock = json_decode(file_get_contents($this->composerLockPath), true);
        
        foreach ($lock['packages'] ?? [] as $package) {
            if ($package['name'] === $packageName) {
                return $package['version'] ?? 'Unknown';
            }
        }

        foreach ($lock['packages-dev'] ?? [] as $package) {
            if ($package['name'] === $packageName) {
                return $package['version'] ?? 'Unknown';
            }
        }

        return 'Unknown';
    }

    /**
     * Get package type
     */
    protected function getPackageType(string $packageName): string
    {
        $composerPath = $this->vendorPath . '/' . $packageName . '/composer.json';
        
        if (file_exists($composerPath)) {
            $composer = json_decode(file_get_contents($composerPath), true);
            return $composer['type'] ?? 'library';
        }

        return 'library';
    }

    /**
     * Get package description
     */
    protected function getPackageDescription(string $packageName): string
    {
        $composerPath = $this->vendorPath . '/' . $packageName . '/composer.json';
        
        if (file_exists($composerPath)) {
            $composer = json_decode(file_get_contents($composerPath), true);
            return $composer['description'] ?? 'No description available';
        }

        return 'No description available';
    }

    /**
     * Get package size
     */
    protected function getPackageSize(string $packageName): string
    {
        $packagePath = $this->vendorPath . '/' . $packageName;
        
        if (is_dir($packagePath)) {
            $size = $this->getDirectorySize($packagePath);
            return $this->formatBytes($size);
        }

        return 'Unknown';
    }

    /**
     * Get total vendor directory size
     */
    protected function getTotalVendorSize(): int
    {
        if (!is_dir($this->vendorPath)) {
            return 0;
        }

        return $this->getDirectorySize($this->vendorPath);
    }

    /**
     * Calculate directory size recursively
     */
    protected function getDirectorySize(string $directory): int
    {
        $size = 0;
        
        if (!is_dir($directory)) {
            return 0;
        }

        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $size += $file->getSize();
                }
            }
        } catch (\Exception $e) {
            // If we can't read the directory, return 0
            return 0;
        }

        return $size;
    }

    /**
     * Format bytes to human readable format
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}