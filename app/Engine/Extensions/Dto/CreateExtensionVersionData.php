<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One version of an extension as it was fetched and checked.
 */
final class CreateExtensionVersionData extends JournalDto
{
    /**
     * @param  string  $commit
     * @param  string  $version
     * @param  string  $digest
     * @param  string  $files  the files, packed
     * @param  ExtensionFacts  $facts
     * @param  list<array{type: string, about: string|null}>  $refusals  as ExtensionRefusal::stored() gives them
     * @param  Option<string>  $madeFor
     * @param  Option<string>  $readAccountId  the account that read the files; none for one anybody reads
     * @param  Option<string>  $readActorId  whose account that is
     * @param  Option<string>  $followedBranch  the branch it was fetched from, none for a release or the default one
     */
    public function __construct(
        public readonly string $commit,
        public readonly string $version,
        public readonly string $digest,
        public readonly string $files,
        public readonly ExtensionFacts $facts,
        public readonly array $refusals = [],
        public readonly Option $madeFor = new None(),
        public readonly Option $readAccountId = new None(),
        public readonly Option $readActorId = new None(),
        public readonly Option $followedBranch = new None(),
    ) {}
}
