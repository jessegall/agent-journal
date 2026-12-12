<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BreakLongCalls;

final class Report
{
    public function line(): string
    {
        return $this->join(
            'first argument is long enough',
            'second argument is long enough',
            'third argument is longer',
        );
    }

    public function short(): string
    {
        return $this->join('a', 'b');
    }

    private function join(string ...$parts): string
    {
        return implode(' ', $parts);
    }
}
