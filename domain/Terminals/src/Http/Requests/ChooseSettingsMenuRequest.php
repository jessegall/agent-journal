<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Http\Requests\Concerns\ParsesScreenChoice;
use Domain\Terminals\Http\Requests\Concerns\ParsesSwitchKey;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A choice made on a running conversation's settings or on one of their lists, sent with the run's token.
 */
#[Scoped]
final class ChooseSettingsMenuRequest extends FormRequest
{
    use ParsesScreenChoice;
    use ParsesSwitchKey;

    /**
     * The version, the screen, the button and the values are required; each choice is at most 200 characters.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return self::choiceRules(['settings', 'start-choice']);
    }
}
