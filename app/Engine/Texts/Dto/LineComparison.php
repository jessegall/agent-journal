<?php

declare(strict_types=1);

namespace App\Engine\Texts\Dto;

use App\Engine\Data\JournalDto;

/**
 * The lines of two compared texts, each marked where the other lacks it.
 */
final class LineComparison extends JournalDto
{
    /**
     * @param  list<ComparedLine>  $first
     * @param  list<ComparedLine>  $second
     */
    public function __construct(
        public readonly array $first,
        public readonly array $second,
    ) {}
}
