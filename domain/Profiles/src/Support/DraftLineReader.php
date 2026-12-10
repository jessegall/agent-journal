<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use Domain\Profiles\Dtos\DraftReplacement;

/**
 * @deprecated
 */
final readonly class DraftLineReader
{
    private function __construct(public int $start, public int $end) {}

    public static function touchedBy(string $source, DraftReplacement $change): self
    {
        $start = self::firstTouchedLineStart($source, $change);

        $end = strpos($source, "\n", $change->end());

        if ($end === false) {
            return new self($start, strlen($source));
        }

        return new self($start, $end + 1);
    }

    public function isBefore(self $other): bool
    {
        return $this->end <= $other->start && $this->start < $other->start;
    }

    private static function firstTouchedLineStart(string $source, DraftReplacement $change): int
    {
        $before = substr($source, 0, $change->start);

        if (self::startsAtNewLine($change, $source)) {
            $before = substr($before, 0, -1);
        }

        $previousBreak = strrpos($before, "\n");

        if ($previousBreak === false) {
            return 0;
        }

        return $previousBreak + 1;
    }

    private static function startsAtNewLine(DraftReplacement $change, string $source): bool
    {
        return $change->before === '' && $change->start > 0 && $source[$change->start - 1] === "\n";
    }
}
