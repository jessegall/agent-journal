<?php

declare(strict_types=1);

namespace App\Engine\Projects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderSource;
use App\Engine\Projects\Contracts\WritableFolderSource;
use App\Engine\Projects\Dto\WorkingFolder;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder an actor works in: the one a domain gives it, otherwise its scratch folder.
 */
#[Scoped]
final readonly class WorkingFolderReader implements Contracts\WorkingFolderReader
{
    /**
     * The scratch folder every agent's container holds.
     */
    public const string SCRATCH_FOLDER = '/projects/scratch';

    public function __construct(private Journal $journal) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folderOf(Actor $actor): WorkingFolder
    {
        foreach ($this->sources() as $source) {
            foreach ($source->folderFor($actor) as $folder) {
                return $folder;
            }
        }

        return new WorkingFolder(self::SCRATCH_FOLDER, []);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prepareAgain(Actor $actor): void
    {
        foreach ($this->sources() as $source) {
            $source->prepareAgain($actor);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
     * {@inheritDoc}
     */
    #[Override]
    public function mountsWritableFolder(Actor $actor): bool
    {
        return array_any(
            $this->journal->extensions()->implementing(WritableFolderSource::class)->make(),
            static fn (WritableFolderSource $source): bool => $source->mountsWritableFolderFor($actor),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function projectKeyOf(Actor $actor): Option
    {
        foreach ($this->sources() as $source) {
            foreach ($source->projectKeyFor($actor) as $key) {
                return new Some($key);
            }
        }

        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function worksOnRepository(Actor $actor, string $address): bool
    {
        return array_any(
            $this->sources(),
            static fn (WorkingFolderSource $source): bool => $source->worksOnRepository($actor, $address),
        );
    }

    /**
     * The folder sources of the enabled domains.
     *
     * @return list<WorkingFolderSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(WorkingFolderSource::class)->make();
    }
}
