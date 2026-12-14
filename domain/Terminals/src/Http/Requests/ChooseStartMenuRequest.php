<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Dtos\StartSelection;
use Domain\Terminals\Menus\StartMenuReader;
use Illuminate\Validation\Rule;

/**
 * A choice made on the start screen or on one of its lists: the version of the screens, the screen it was made on, the
 * item or option chosen, the digest of what the screen was made from, and the screen's values.
 */
final class ChooseStartMenuRequest extends TerminalRequest
{
    /**
     * The screens a choice can be made on.
     */
    private const array SCREENS = [
        'start',
        'start-choice',
    ];

    /**
     * The version, the screen, the button and the values are required; each choice is at most 200 characters.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => [
                'required',
                Rule::in(['1']),
            ],
            'screen' => [
                'required',
                Rule::in(self::SCREENS),
            ],
            'button' => [
                'required',
                'string',
                'max:200',
            ],
            'values' => [
                'required',
                'array',
            ],
            'values.revision' => [
                'required',
                'string',
            ],
            'values.item' => [
                'nullable',
                Rule::in(StartMenuReader::CHOSEN_ITEMS),
            ],
            'values.program' => [
                'nullable',
                'string',
                'max:200',
            ],
            'values.account' => [
                'nullable',
                'string',
                'max:200',
            ],
            'values.model' => [
                'nullable',
                'string',
                'max:200',
            ],
            'values.effort' => [
                'nullable',
                'string',
                'max:200',
            ],
        ];
    }

    /**
     * The screen the choice was made on.
     */
    public function screen(): string
    {
        return $this->string('screen')->value();
    }

    /**
     * The item or the option chosen.
     */
    public function button(): string
    {
        return $this->string('button')->value();
    }

    /**
     * The digest of what the screen was made from.
     */
    public function revision(): string
    {
        return $this->string('values.revision')->value();
    }

    /**
     * The item of the start screen a list chooses for.
     */
    public function item(): string
    {
        return $this->string('values.item')->value();
    }

    /**
     * What the screen was made with.
     */
    public function selection(): StartSelection
    {
        return StartSelection::from([
            'program' => $this->string('values.program')->value(),
            'account' => $this->string('values.account')->value(),
            'model' => $this->string('values.model')->value(),
            'effort' => $this->string('values.effort')->value(),
        ]);
    }
}
