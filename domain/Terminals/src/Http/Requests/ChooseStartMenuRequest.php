<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Http\Requests\Concerns\ParsesScreenChoice;
use Illuminate\Container\Attributes\Scoped;

/**
 * A choice made on the start screen or on one of its lists, sent with the linked folder's key.
 */
#[Scoped]
final class ChooseStartMenuRequest extends TerminalRequest
{
    use ParsesScreenChoice;

    /**
     * The version, the screen, the button and the values are required; each choice is at most 200 characters.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return self::choiceRules(['start', 'start-choice']);
    }
}
