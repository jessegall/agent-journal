<?php

declare(strict_types=1);

namespace Tests\Fixtures\AnswerParts;

use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;

/**
 * Answer lines made from a registered key, a constant holding one, a key nobody registered and words put together by
 * hand; only the first two pass.
 */
final class StrayLines
{
    private const string GUIDE = 'core.root.guide';

    /**
     * @return list<ContextLine|MessageLine>
     */
    public function lines(string $name): array
    {
        return [
            new ContextLine('core.root.guide'),
            new ContextLine(self::GUIDE),
            new MessageLine('core.nobody.wrote_this'),
            new MessageLine("Hello {$name}"),
        ];
    }
}
