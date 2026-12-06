<?php

declare(strict_types=1);

/**
 * Prints what the Files funnel does for repeated reads, as counts over a temporary folder: opens (Files::readCount) and
 * fingerprint stats for 1000 reads of one file, whether a file past the limit is kept, the bytes kept, and the levels a
 * deep list walks.
 *
 *   php tools/refactoring/files-counts.php
 */

use App\Support\Files;
use App\Support\Files\ClosedFolderList;
use App\Support\Files\Dtos\Depth;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\Files\Exceptions\DepthTooDeep;
use App\Support\Files\FileContentCache;
use App\Support\Files\FileWriter;
use App\Support\Files\FolderWalker;
use App\Support\Files\PathConfinement;
use App\Support\Files\RootFolderPathReader;
use App\Support\Files\RootFolderSettingReader;
use App\Support\ProjectCode;
use Illuminate\Config\Repository;
use Illuminate\Filesystem\Filesystem;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

const CACHED_BYTES = 32 * 1024 * 1024;

const LARGEST_CACHED_FILE = 1024 * 1024;

$folder = sys_get_temp_dir().'/files-counts-'.bin2hex(random_bytes(6));
mkdir("{$folder}/many", 0o700, true);
file_put_contents("{$folder}/unchanged.json", str_repeat('x', 50 * 1024));
file_put_contents("{$folder}/large.log", str_repeat('x', 2 * 1024 * 1024));

foreach (range(1, 200) as $number) {
    file_put_contents("{$folder}/many/{$number}.txt", str_repeat('x', 10 * 1024));
}

mkdir($folder.'/deep/'.implode('/', array_map(fn (int $level) => "level-{$level}", range(1, 17))), 0o700, true);

// A file changed within the last second is never kept, so the files settle first.
sleep(2);

$config = new Repository(['journal' => ['files' => ['rootFolders' => ['project' => $folder, 'temporary' => $folder]]]]);
$roots = new RootFolderPathReader(new RootFolderSettingReader($config));
$closed = new ClosedFolderList($roots);
$confinement = new PathConfinement($roots, $closed);
$contents = new FileContentCache(CACHED_BYTES, LARGEST_CACHED_FILE);
$walker = new FolderWalker($roots, $closed, $confinement);
$files = new Files($roots, $confinement, $contents, $walker, ProjectCode::over($folder), new FileWriter());

$unchanged = FilePath::in(RootFolder::Project, 'unchanged.json');

foreach (range(1, 1000) as $read) {
    $files->read($unchanged);
}

$large = FilePath::in(RootFolder::Project, 'large.log');
$files->read($large);
$files->read($large);
$keptBefore = $contents->keptBytes();

foreach (range(1, 200) as $number) {
    $files->read(FilePath::in(RootFolder::Project, "many/{$number}.txt"));
}

$walked = $files->list(FilePath::in(RootFolder::Project, 'deep'), Depth::levels(16));

try {
    $files->list(FilePath::in(RootFolder::Project, 'deep'), Depth::levels(17));
    $refused = 'no';
} catch (DepthTooDeep) {
    $refused = 'yes, before any read';
}

$deepest = max(array_map(fn (FilePath $path) => substr_count($path->relative, '/'), $walked->paths()));

echo 'Ran with cached_bytes '.CACHED_BYTES.', largest_cached_file '.LARGEST_CACHED_FILE.', depth limit '.Depth::LEVEL_LIMIT."\n";
echo "1000 reads of an unchanged 50 KB file: {$files->readCount($unchanged)} open, 1000 fingerprint stats\n";
echo "2 MiB file read twice: {$files->readCount($large)} opens, kept: ".($keptBefore === 50 * 1024 ? 'no' : 'yes')."\n";
echo '200 reads of 200 different 10 KB files: '.$contents->keptBytes().' bytes kept, under cached_bytes: '.($contents->keptBytes() <= CACHED_BYTES ? 'yes' : 'no')."\n";
echo "A list of a tree 17 deep at Depth::levels(16): {$walked->count()} entries, {$deepest} levels walked\n";
echo "Depth::levels(17) refused: {$refused}\n";

new Filesystem()->deleteDirectory($folder);
