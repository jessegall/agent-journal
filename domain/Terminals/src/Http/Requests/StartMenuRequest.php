<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Http\Requests\Concerns\ParsesTypingSupport;

/**
 * The start screen asked for again with what it showed: the program, the account, the model and the effort, each left
 * out for a first screen.
 */
final class StartMenuRequest extends TerminalRequest
{
    use ParsesOptionalInput;
    use ParsesTypingSupport;

    /**
     * The notice a terminal asks for after the journal did not register its chat.
     */
    public const string NOT_REGISTERED = 'not-registered';

    /**
     * What the request names, each empty when it names none.
     */
    public function selection(): StartSelection
    {
        return StartSelection::from([
            'program' => $this->optionalString('program')->getOrElse(''),
            'account' => $this->optionalString('account')->getOrElse(''),
            'model' => $this->optionalString('model')->getOrElse(''),
            'effort' => $this->optionalString('effort')->getOrElse(''),
            'wake' => $this->optionalString('wake')->getOrElse(''),
            'tabChoices' => StartSelection::tabChoicesIn($this->all()),
            'canType' => $this->canType(),
            'skip' => $this->optionalString('skip')->getOrElse(''),
            'name' => $this->optionalString('name')->getOrElse(''),
            'folder' => $this->optionalString('folder')->getOrElse('here'),
            'isGitRepository' => $this->optionalString('git')->getOrElse('') === 'yes',
        ]);
    }

    /**
     * Whether the terminal opens the screen again because the journal did not register its chat.
     */
    public function isUnregistered(): bool
    {
        return $this->optionalString('notice')->getOrElse('') === self::NOT_REGISTERED;
    }
}
