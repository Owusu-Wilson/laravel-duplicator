<?php

namespace OwusuWilson\LaravelDuplicator\Http\Controllers;

use Illuminate\Routing\Controller;
use OwusuWilson\LaravelDuplicator\Services\PackageAnalyzer;

class PackagesController extends Controller
{
    protected $packageAnalyzer;

    public function __construct(PackageAnalyzer $packageAnalyzer)
    {
        $this->packageAnalyzer = $packageAnalyzer;
    }

    /**
     * Display packages overview
     */
    public function index()
    {
        $data = [
            'composerInfo' => $this->packageAnalyzer->getComposerInfo(),
            'packages' => $this->packageAnalyzer->getPackages(),
            'devPackages' => $this->packageAnalyzer->getDevPackages(),
            'summary' => $this->packageAnalyzer->getPackagesSummary(),
            'autoload' => $this->packageAnalyzer->getAutoloadInfo(),
            'scripts' => $this->packageAnalyzer->getScripts(),
        ];

        return view('duplicator::packages', compact('data'));
    }

    /**
     * Analyze packages in detail
     */
    public function analyze()
    {
        try {
            $analysis = [
                'security' => $this->packageAnalyzer->checkSecurity(),
                'outdated' => $this->packageAnalyzer->getOutdatedPackages(),
                'licenses' => $this->packageAnalyzer->getLicenseInfo(),
                'sizes' => $this->packageAnalyzer->getPackageSizes(),
                'dependencies' => $this->packageAnalyzer->getDependencyTree(),
            ];

            return response()->json([
                'success' => true,
                'analysis' => $analysis
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Package analysis failed: ' . $e->getMessage()
            ], 500);
        }
    }
}