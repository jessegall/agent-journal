<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\TextKeys\Domain\Notes;

final class NotePage
{
    private const string DELETE_QUESTION = 'Delete this note?';

    public string $titleLabel = 'All notes';

    public function question(int $number): string
    {
        return self::DELETE_QUESTION." It is note {$number}.";
    }
}
