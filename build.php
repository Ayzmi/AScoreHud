<?php

declare(strict_types=1);

/**
 * Builds dist/ScoreHud.phar from this repository.
 *
 * Usage (from the repository root):
 *   php -d phar.readonly=0 build.php
 *
 * The phar bundles the plugin sources, its resources and the virions in
 * virions/ so the resulting file is self-contained (no libs folder needed).
 */

const OUTPUT = __DIR__ . '/dist/ScoreHud.phar';

if((int) ini_get('phar.readonly') !== 0){
	fwrite(STDERR, "phar.readonly is enabled. Run: php -d phar.readonly=0 build.php" . PHP_EOL);
	exit(1);
}

$root = __DIR__;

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
addFiles($phar, $root, 'resources', 'resources/');

// Plugin classes.
addFiles($phar, $root, 'src', 'src/');

// Virion classes, merged into src/ with their original namespaces.
addFiles($phar, $root, 'virions/ScoreFactory/src', 'src/');
addFiles($phar, $root, 'virions/ConfigUpdater/src', 'src/');

$phar->setStub('<?php __HALT_COMPILER();');

$phar->stopBuffering();

$size = filesize(OUTPUT);
$hash = hash_file('sha256', OUTPUT);

echo "Built: " . OUTPUT . PHP_EOL;
echo "Size:  " . number_format($size / 1024, 1) . " KB" . PHP_EOL;
echo "SHA256: $hash" . PHP_EOL;
