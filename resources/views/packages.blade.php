@extends('duplicator::layout')

@section('title', 'Packages - Laravel Duplicator')

@section('content')
<div class="container mx-auto px-4 py-8">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Package Management</h1>
        <p class="text-gray-600">Overview of your application's dependencies and packages</p>
    </div>

    <!-- Package Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Total Packages</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $data['summary']['total_packages'] }}</p>
                </div>
                <div class="text-blue-500">
                    <i class="fas fa-box text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Production</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $data['summary']['production_packages'] }}</p>
                </div>
                <div class="text-green-500">
                    <i class="fas fa-cubes text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Development</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $data['summary']['development_packages'] }}</p>
                </div>
                <div class="text-yellow-500">
                    <i class="fas fa-tools text-2xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Vendor Size</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $data['summary']['vendor_size'] }}</p>
                </div>
                <div class="text-purple-500">
                    <i class="fas fa-hdd text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Composer Information -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                Project Information
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Name:</span>
                    <span class="font-medium">{{ $data['composerInfo']['name'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Type:</span>
                    <span class="font-medium">{{ $data['composerInfo']['type'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Version:</span>
                    <span class="font-medium">{{ $data['composerInfo']['version'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">License:</span>
                    <span class="font-medium">{{ $data['composerInfo']['license'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">PHP Requirement:</span>
                    <span class="font-medium">{{ $data['composerInfo']['php_requirement'] }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Laravel Version:</span>
                    <span class="font-medium">{{ $data['composerInfo']['laravel_requirement'] }}</span>
                </div>
            </div>
            @if($data['composerInfo']['description'])
                <div class="mt-4 p-3 bg-gray-50 rounded">
                    <p class="text-sm text-gray-700">{{ $data['composerInfo']['description'] }}</p>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-lg shadow-md p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-clock mr-2 text-green-500"></i>
                Update Information
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600">Composer Lock:</span>
                    <span class="font-medium {{ $data['summary']['composer_lock_exists'] ? 'text-green-600' : 'text-red-600' }}">
                        {{ $data['summary']['composer_lock_exists'] ? 'Present' : 'Missing' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Last Update:</span>
                    <span class="font-medium">{{ $data['summary']['last_update'] }}</span>
                </div>
            </div>
            
            <div class="mt-4 flex space-x-2">
                <button onclick="analyzePackages()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded text-sm">
                    <i class="fas fa-search mr-1"></i>
                    Analyze Packages
                </button>
                <button onclick="refreshPackages()" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded text-sm">
                    <i class="fas fa-refresh mr-1"></i>
                    Refresh
                </button>
            </div>
        </div>
    </div>

    <!-- Package Tables -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
        <!-- Production Packages -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                    <i class="fas fa-cube mr-2 text-green-500"></i>
                    Production Packages
                </h3>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 sticky top-0">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Package</th>
                            <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Version</th>
                            <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Size</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($data['packages'] as $package)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div>
                                    <div class="font-medium text-gray-900">{{ $package['name'] }}</div>
                                    <div class="text-sm text-gray-500 truncate">{{ Str::limit($package['description'], 50) }}</div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <div>{{ $package['version'] }}</div>
                                @if($package['installed_version'] !== $package['version'])
                                    <div class="text-xs text-blue-600">Installed: {{ $package['installed_version'] }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $package['size'] }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-gray-500">No production packages found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Development Packages -->
        <div class="bg-white rounded-lg shadow-md">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                    <i class="fas fa-tools mr-2 text-yellow-500"></i>
                    Development Packages
                </h3>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 sticky top-0">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Package</th>
                            <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Version</th>
                            <th class="px-4 py-3 text-left text-sm font-medium text-gray-700">Size</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($data['devPackages'] as $package)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div>
                                    <div class="font-medium text-gray-900">{{ $package['name'] }}</div>
                                    <div class="text-sm text-gray-500 truncate">{{ Str::limit($package['description'], 50) }}</div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <div>{{ $package['version'] }}</div>
                                @if($package['installed_version'] !== $package['version'])
                                    <div class="text-xs text-blue-600">Installed: {{ $package['installed_version'] }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $package['size'] }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-gray-500">No development packages found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Autoload Information -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-code mr-2 text-purple-500"></i>
            Autoload Configuration
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="font-medium text-gray-700 mb-2">PSR-4 Autoloading</h4>
                @if(!empty($data['autoload']['psr4']))
                    <div class="space-y-1">
                        @foreach($data['autoload']['psr4'] as $namespace => $path)
                        <div class="text-sm bg-gray-50 p-2 rounded">
                            <span class="font-mono text-blue-600">{{ $namespace }}</span> → 
                            <span class="font-mono text-gray-600">{{ is_array($path) ? implode(', ', $path) : $path }}</span>
                        </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500">No PSR-4 autoloading configured</p>
                @endif

                @if(!empty($data['autoload']['psr4_dev']))
                    <h5 class="font-medium text-gray-700 mt-4 mb-2">Development PSR-4</h5>
                    <div class="space-y-1">
                        @foreach($data['autoload']['psr4_dev'] as $namespace => $path)
                        <div class="text-sm bg-yellow-50 p-2 rounded">
                            <span class="font-mono text-yellow-700">{{ $namespace }}</span> → 
                            <span class="font-mono text-gray-600">{{ is_array($path) ? implode(', ', $path) : $path }}</span>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
            
            <div>
                @if(!empty($data['autoload']['classmap']) || !empty($data['autoload']['files']))
                    <h4 class="font-medium text-gray-700 mb-2">Other Autoloading</h4>
                    
                    @if(!empty($data['autoload']['classmap']))
                        <div class="space-y-1">
                            @foreach($data['autoload']['classmap'] as $path)
                            <div class="text-sm bg-gray-50 p-2 rounded">
                                <span class="font-mono text-gray-600">{{ $path }}</span>
                            </div>
                            @endforeach
                        </div>
                    @endif

                    @if(!empty($data['autoload']['files']))
                        <h5 class="font-medium text-gray-700 mt-4 mb-2">Files</h5>
                        <div class="space-y-1">
                            @foreach($data['autoload']['files'] as $path)
                            <div class="text-sm bg-gray-50 p-2 rounded">
                                <span class="font-mono text-gray-600">{{ $path }}</span>
                            </div>
                            @endforeach
                        </div>
                    @endif
                @else
                    <p class="text-sm text-gray-500">No other autoloading configured</p>
                @endif
            </div>
        </div>
    </div>