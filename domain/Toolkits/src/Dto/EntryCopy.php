<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * A copy of one revision of an entry as it is reviewed: the revision, the free key made of its name, its name, the new
 * name of each program a copied tool offers, and the fingerprint of the review its author saw.
 */
final class EntryCopy extends JournalDto
{
    /**
     * @param  int  $revision
     * @param  string  $key
     * @param  string  $name
     * @param  array<string, string>  $exports  each program of the copied tool and the name the copy offers it under
     * @param  Option<string>  $preview  none when the author saw no review, as an agent through a tool
     */
    public function __construct(
        public readonly int $revision,
        public readonly string $key,
        public readonly string $name,
        public readonly array $exports,
        public readonly Option $preview,
    ) {}
}
