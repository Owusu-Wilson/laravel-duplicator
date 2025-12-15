<?php

namespace OwusuWilson\LaravelDuplicator\Services;

class ConfigAnalyzer
{
	/**
	 * Get the current duplicator configuration
	 */
	public function getConfig(): array
	{
		return config('duplicator');
	}

	/**
	 * Validate duplicator configuration
	 */
	public function validateConfig(): array
	{
		$config = config('duplicator');
		$errors = [];

		if (!isset($config['enabled'])) {
			$errors[] = 'Missing "enabled" key.';
		}
		if (empty($config['output']['directory'] ?? '')) {
			$errors[] = 'Output directory is not set.';
		}
		if (empty($config['output']['filename_pattern'] ?? '')) {
			$errors[] = 'Filename pattern is not set.';
		}
		if (!is_array($config['exclude'] ?? null)) {
			$errors[] = 'Exclude patterns must be an array.';
		}
		if (!is_array($config['force_include'] ?? null)) {
			$errors[] = 'Force include must be an array.';
		}
		if (!isset($config['database']['include_data'])) {
			$errors[] = 'Missing database.include_data key.';
		}
		if (!is_array($config['database']['exclude_tables'] ?? null)) {
			$errors[] = 'Database exclude_tables must be an array.';
		}
		if (!isset($config['installer']['create_installer'])) {
			$errors[] = 'Missing installer.create_installer key.';
		}
		return [
			'valid' => empty($errors),
			'errors' => $errors,
		];
	}

	/**
	 * Get a summary of key config options
	 */
	public function getSummary(): array
	{
		$config = config('duplicator');
		return [
			'enabled' => $config['enabled'] ?? null,
			'route_prefix' => $config['route_prefix'] ?? null,
			'output_directory' => $config['output']['directory'] ?? null,
			'filename_pattern' => $config['output']['filename_pattern'] ?? null,
			'exclude_count' => isset($config['exclude']) ? count($config['exclude']) : 0,
			'force_include_count' => isset($config['force_include']) ? count($config['force_include']) : 0,
			'database_include_data' => $config['database']['include_data'] ?? null,
			'installer_enabled' => $config['installer']['create_installer'] ?? null,
		];
	}
}
