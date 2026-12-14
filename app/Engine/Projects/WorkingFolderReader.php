<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Projects\Contracts\WorkingFolderSource;
use App\Engine\Projects\Contracts\WorkingFolderSourceProvider;
use App\Engine\Projects\Dtos\WorkingFolder;
use Illuminate\Contracts\Container\Container;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
        foreach ($this->sources() as $source) {
            foreach ($source->folderFor($actor) as $folder) {
                return $folder;
            }
        }

        return WorkingFolder::from(['path' => self::SCRATCH_FOLDER, 'mounts' => []]);
    }

    /**
     * The folder on the server whose files the actor works on, to read them without a start; none for an actor that
     * works in its scratch folder or on a machine of its own.
     *
     * @param  Actor  $actor
     * @return Option<WorkingFolder>
     */
    public function readableFolderOf(Actor $actor): Option
    {
        foreach ($this->sources() as $source) {
            foreach ($source->readableFolderFor($actor) as $folder) {
                return new Some($folder);
            }
        }

        return None::create();
    }

    /**
     * The folder sources of the enabled domains.
     *
     * @return list<WorkingFolderSource>
     */
    private function sources(): array
    {
        $sources = [];

        foreach ($this->domains->providing(WorkingFolderSourceProvider::class) as $domain) {
            $sources[] = $this->container->make($domain->workingFolderSource());
        }

        return $sources;
    }
}
