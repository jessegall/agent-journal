<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests\Concerns;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Menus\StartMenuReader;
use Illuminate\Validation\Rule;

/**
 * Reads a choice the journal command sends from one of its screens: the version of the screens, the screen it was made
 * on, the item or option chosen, the digest of what the screen was made from, and the screen's values.
 */
trait ParsesScreenChoice
{
    use ParsesOptionalInput;
    use ParsesTypingSupport;

    /**
     * The checks of a choice made on one of the screens.
     *
     * @param  list<string>  $screens
     * @return array<string, list<mixed>>
     */
    protected static function choiceRules(array $screens): array
    {
        return [
            'version' => [
                'required',
                Rule::in(['1']),
            ],
            'screen' => [
                'required',
                Rule::in($screens),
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
            'values.*' => [
                'nullable',
                'string',
                'max:200',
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
     * The item a list chooses for.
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
            'wake' => $this->optionalString('values.wake'),
            'tabChoices' => StartSelection::tabChoicesIn($this->array('values')),
            'canType' => $this->canType(),
            'skip' => $this->optionalString('values.skip'),
            'name' => $this->optionalString('values.name'),
            'folder' => $this->string('values.folder', 'here')->value(),
            'isGitRepository' => $this->string('values.git')->value() === 'yes',
        ]);
    }
}
