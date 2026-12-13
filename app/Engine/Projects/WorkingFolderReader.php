<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Projects\Contracts\WorkingFolderSource;
use App\Engine\Projects\Contracts\WorkingFolderSourceProvider;
use App\Engine\Projects\Dtos\WorkingFolder;
use Illuminate\Contracts\Container\Container;

/**
 * The folder an actor works in: the one a domain gives it, otherwise its scratch folder.
 */
final readonly class WorkingFolderReader
{
    /**
     * The scratch folder every agent's container holds.
     */
    public const string SCRATCH_FOLDER = '/projects/scratch';

    public function __construct(private DomainRegistry $domains, private Container $container) {}

    /**
     * The actor's folder from the domain that gives one, or its scratch folder with nothing more mounted.
     */
    public function folderOf(Actor $actor): WorkingFolder
    {
        foreach ($this->domains->providing(WorkingFolderSourceProvider::class) as $domain) {
            /**
             * @var WorkingFolderSource $source
             */
            $source = $this->container->make($domain->workingFolderSource());

            foreach ($source->folderFor($actor) as $folder) {
                return $folder;
            }
        }

        return WorkingFolder::from(['path' => self::SCRATCH_FOLDER, 'mounts' => []]);
    }
}
