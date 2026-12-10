<?php

declare(strict_types=1);

namespace App\Processes\Grammar;

use App\Processes\Grammar\Dtos\WordSegment;
use App\Processes\Grammar\Unparsed\UnparsedSubstitutionWord;

/**
 * One segment of a word still to search for substitutions, with the reading it belongs to.
 *
 * @deprecated
 */
final readonly class PendingSegment
{
    public function __construct(public UnparsedSubstitutionWord $toParse, public WordSegment $segment) {}

    /**
     * @return list<self>
     */
    public static function allOf(UnparsedSubstitutionWord $toParse): array
    {
        return array_map(fn (WordSegment $segment) => new self($toParse, $segment), $toParse->word->segments);
    }
}
