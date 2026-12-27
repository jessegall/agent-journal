<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ImportSource;
use Domain\Projects\Exceptions\ProjectRefused;

/**
 * Finds the source of an import among the domains that bring files.
 */
final readonly class ImportSourceFinder
{
    public function __construct(private Journal $journal) {}

    /**
     * The source of the files of the work; none once it is gone, such as an account that was disconnected.
     *
     * @param  string  $fillId
     * @return Option<ImportSource>
     */
    public function find(string $fillId): Option
    {
        $sources = $this->journal->extensions()->implementing(ImportSource::class)->make();

        return Option::fromValue(
            array_find($sources, static fn (ImportSource $source): bool => $source->holds($fillId)),
        );
    }

    /**
     * The source of the files of the work.
     *
     * @throws ProjectRefused once it is gone
     */
    public function findOrFail(string $fillId): ImportSource
    {
        return $this->find($fillId)->getOrThrow(ProjectRefused::importSourceGone());
    }
}
