<?php

namespace OwusuWilson\LaravelDuplicator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use OwusuWilson\LaravelDuplicator\Services\ZipGenerator;
use OwusuWilson\LaravelDuplicator\Services\DatabaseAnalyzer;
use OwusuWilson\LaravelDuplicator\Services\PackageAnalyzer;
use OwusuWilson\LaravelDuplicator\Services\ConfigAnalyzer;
use Illuminate\Support\Facades\Storage;

class DuplicatorController extends Controller
{
    protected $zipGenerator;
    protected $databaseAnalyzer;
    protected $packageAnalyzer;
    protected $configAnalyzer;

    public function __construct(
        ZipGenerator $zipGenerator,
        DatabaseAnalyzer $databaseAnalyzer,
        PackageAnalyzer $packageAnalyzer,
        ConfigAnalyzer $configAnalyzer
    ) {
        $this->zipGenerator = $zipGenerator;
        $this->databaseAnalyzer = $databaseAnalyzer;
        $this->packageAnalyzer = $packageAnalyzer;
        $this->configAnalyzer = $configAnalyzer;
    }

    public function index()
    {
        $data = [
            'appName' => config('app.name'),
            'appVersion' => $this->getAppVersion(),
            'laravelVersion' => app()->version(),
            'phpVersion' => PHP_VERSION,
            'databaseStatus' => $this->databaseAnalyzer->getConnectionStatus(),
            'totalPackages' => $this->packageAnalyzer->getTotalPackages(),
            'appSize' => $this->getAppSize(),
            'lastGenerated' => $this->getLastGeneratedPackage(),
        ];

        return view('duplicator::dashboard', compact('data'));
    }

    public function generate(Request $request)
    {
        try {
            $options = [
                'include_database' => $request->boolean('include_database', true),
                'include_storage' => $request->boolean('include_storage', true),
                'include_logs' => $request->boolean('include_logs', false),
                'create_installer' => $request->boolean('create_installer', true),
            ];

            $result = $this->zipGenerator->generate($options);

            return response()->json([
                'success' => true,
                'message' => 'Package generated successfully!',
                'filename' => $result['filename'],
                'size' => $result['size'],
                'download_url' => route('duplicator.download', ['filename' => $result['filename']])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate package: ' . $e->getMessage()
            ], 500);
        }
    }

    public function download($filename)
    {
        $filepath = config('duplicator.output.directory') . '/' . $filename;
        
        if (!file_exists($filepath)) {
            abort(404, 'Package not found');
        }

        return response()->download($filepath)->deleteFileAfterSend();
    }

    public function cleanup($filename)
    {
        $filepath = config('duplicator.output.directory') . '/' . $filename;
        
        if (file_exists($filepath)) {
            unlink($filepath);
        }

        return response()->json(['success' => true]);
    }

    protected function getAppVersion()
    {
        $composerPath = base_path('composer.json');
        if (file_exists($composerPath)) {
            $composer = json_decode(file_get_contents($composerPath), true);
            return $composer['version'] ?? '1.0.0';
        }
        return '1.0.0';
    }

    protected function getAppSize()
    {
        $size = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(base_path(), \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $size += $file->getSize();
        }

        return $this->formatBytes($size);
    }

    protected function formatBytes($bytes, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    protected function getLastGeneratedPackage()
    {
        $outputDir = config('duplicator.output.directory');
        if (!is_dir($outputDir)) {
            return null;
        }

        $files = glob($outputDir . '/*.zip');
        if (empty($files)) {
            return null;
        }

        $latestFile = null;
        $latestTime = 0;

        foreach ($files as $file) {
            $time = filemtime($file);
            if ($time > $latestTime) {
                $latestTime = $time;
                $latestFile = $file;
            }
        }

        return $latestFile ? [
            'filename' => basename($latestFile),
            'size' => $this->formatBytes(filesize($latestFile)),
            'created_at' => date('Y-m-d H:i:s', $latestTime)
        ] : null;
    }
}