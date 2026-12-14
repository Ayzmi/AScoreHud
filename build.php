<?php

declare(strict_types=1);

/**
 * Builds dist/AScoreHud.phar from this repository.
 *
 * Usage (from the repository root):
 *   php -d phar.readonly=0 build.php
 *
 * The phar bundles the plugin sources, its resources and the vendored libraries
 * that live under src/. The Altay plugin hub uses the same layout, so a phar
 * built by the hub contains everything the plugin needs at runtime.
 */

const PLUGIN_NAME = 'AScoreHud';
const OUTPUT = __DIR__ . '/dist/AScoreHud.phar';

if((int) ini_get('phar.readonly') !== 0){
	fwrite(STDERR, "phar.readonly is enabled. Run: php -d phar.readonly=0 build.php" . PHP_EOL);
	exit(1);
}

$root = __DIR__;

foreach(['plugin.yml', 'LICENSE', 'THIRD_PARTY_NOTICES.md', 'resources', 'src', 'src/jackmd/scorefactory', 'src/jackmd/ConfigUpdater'] as $required){
	if(!file_exists($root . '/' . $required)){
		fwrite(STDERR, "Missing required path: $required" . PHP_EOL);
		exit(1);
	}
}

/** @return string[] */
function collectFiles(string $directory) : array{
	if(!is_dir($directory)){
		throw new RuntimeException("Missing directory: $directory");
	}

	$files = [];
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
	);
	foreach($iterator as $file){
		if($file->isFile()){
			$files[] = $file->getPathname();
		}
	}

	sort($files);
	return $files;
}

function addFiles(Phar $phar, string $root, string $path, string $localPrefix = '') : void{
	$base = $root . '/' . $path;
	foreach(collectFiles($base) as $file){
		$local = $localPrefix . str_replace('\\', '/', substr($file, strlen($base) + 1));
		$phar->addFile($file, $local);
	}
}

if(!is_dir($root . '/dist') && !mkdir($root . '/dist', 0777, true) && !is_dir($root . '/dist')){
	throw new RuntimeException("Could not create dist/");
}

if(file_exists(OUTPUT)){
	unlink(OUTPUT);
}

$phar = new Phar(OUTPUT);
$phar->startBuffering();

// Plugin manifest, license and embedded resources.
$phar->addFile($root . '/plugin.yml', 'plugin.yml');
$phar->addFile($root . '/LICENSE', 'LICENSE');
$phar->addFile($root . '/THIRD_PARTY_NOTICES.md', 'THIRD_PARTY_NOTICES.md');
addFiles($phar, $root, 'resources', 'resources/');

// Plugin classes and vendored libraries. Everything lives under src/ so the
// Altay plugin hub packages it automatically.
addFiles($phar, $root, 'src', 'src/');

$phar->setStub('<?php __HALT_COMPILER();');

$phar->stopBuffering();

$size = filesize(OUTPUT);
$hash = hash_file('sha256', OUTPUT);

file_put_contents(OUTPUT . '.sha256', $hash . '  ' . PLUGIN_NAME . '.phar' . PHP_EOL);

echo "Built:  " . OUTPUT . PHP_EOL;
echo "Size:   " . number_format($size / 1024, 1) . " KB" . PHP_EOL;
echo "SHA256: $hash" . PHP_EOL;
