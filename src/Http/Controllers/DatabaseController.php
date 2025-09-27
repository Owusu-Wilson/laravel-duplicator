<?php

namespace OwusuWilson\LaravelDuplicator\Http\Controllers;

use Illuminate\Routing\Controller;
use OwusuWilson\LaravelDuplicator\Services\DatabaseAnalyzer;

class DatabaseController extends Controller
{
    protected $databaseAnalyzer;

    public function __construct(DatabaseAnalyzer $databaseAnalyzer)
    {
        $this->databaseAnalyzer = $databaseAnalyzer;
    }

    public function index()
    {
        $data = [
            'connectionStatus' => $this->databaseAnalyzer->getConnectionStatus(),
            'databaseInfo' => $this->databaseAnalyzer->getDatabaseInfo(),
            'tables' => $this->databaseAnalyzer->getTables(),
            'migrations' => $this->databaseAnalyzer->getMigrations(),
        ];

        return view('duplicator::database', compact('data'));
    }

    public function testConnection()
    {
        $status = $this->databaseAnalyzer->testConnection();
        
        return response()->json([
            'success' => $status['connected'],
            'message' => $status['message'],
            'details' => $status
        ]);
    }

    public function tables()
    {
        $tables = $this->databaseAnalyzer->getTablesWithDetails();
        
        return response()->json([
            'success' => true,
            'tables' => $tables
        ]);
    }
}