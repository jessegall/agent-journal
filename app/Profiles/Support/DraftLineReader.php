<?php

declare(strict_types=1);

namespace App\Profiles\Support;

use App\Profiles\Dtos\DraftReplacement;

final readonly class DraftLineReader
{
    private function __construct(public int $start, public int $end) {}

    public static function touchedBy(string $source, DraftReplacement $change): self
    {
        $before = substr($source, 0, $change->start);
        $previousBreak = strrpos($before, "\n");
        $start = $previousBreak === false ? 0 : $previousBreak + 1;

        if ($change->before === '' && $change->start > 0 && $source[$change->start - 1] === "\n") {
            $beforeBreak = substr($before, 0, -1);
            $previousBreak = strrpos($beforeBreak, "\n");
            $start = $previousBreak === false ? 0 : $previousBreak + 1;
        }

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
}
