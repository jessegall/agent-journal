<?php

declare(strict_types=1);

namespace App\Stacks\Support;

use App\Models\Asks\AskLevel;
use App\Stacks\Decisions\StateReferenceFactory;
use App\Stacks\References\StateReference;
use App\Stacks\References\SubjectReference;

/**
 * The stack reference of answering one level of an ask, held by the level's holder until the ask closes or moves on.
 */
final class AnswerAskStateReference extends StateReferenceFactory
{
    public static function key(): string
    {
        return 'core.asks.answer';
    }

    public static function forLevel(AskLevel $level): StateReference
    {
        return self::about(
            new SubjectReference($level->id, $level->version),
            ['askId' => $level->ask_id, 'levelId' => $level->id],
        );
    }
}
