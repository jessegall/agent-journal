<?php

declare(strict_types=1);

namespace App\Engine\States\Data;

use App\Engine\Data\JournalData;

/**
 * Where an agent that has to stay in its folder may go, for the program in Rust, which holds each tool against it.
 */
final class FolderReachData extends JournalData
{
    /**
     * @param  string  $folder  the folder it stays in
     * @param  string  $startFolder  the folder its run started in, where its processes run
     * @param  string  $copiesFolder  where the copies of projects stand on a machine, below a home folder
     * @param  string  $home  the home folder of its user
     * @param  list<string>  $openFolders  the folders outside its own that it may use as well
     * @param  list<string>  $namedFolders  what was named to it outside its folder, which it may read
     * @param  bool  $readsOutside  whether it may read everything outside that is not private
     * @param  list<string>  $outputFolders  the folders in which a run saves what its tools gave
     * @param  list<string>  $driverFolders  the folders in a home folder that a driver keeps its own things in
     */
    public function __construct(
        public readonly string $folder,
        public readonly string $startFolder,
        public readonly string $copiesFolder,
        public readonly string $home,
        public readonly array $openFolders,
        public readonly array $namedFolders,
        public readonly bool $readsOutside,
        public readonly array $outputFolders,
        public readonly array $driverFolders,
    ) {}
}
