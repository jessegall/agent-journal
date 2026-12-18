<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BreakLongCalls;

final class Notice
{
    /**
     * @return list<string>
     */
    public function lines(string $title, string $address): array
    {
        return array_merge(['The notice is kept.
Read it again later.'], array_filter(
            [$title, $address, 'the third line of the notice'],
            static fn (string $line): bool => $line !== 'none',
        ));
    }
}
