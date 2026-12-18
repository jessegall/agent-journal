<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Http\Requests\Concerns\ParsesTypingSupport;

/**
 * The start screen requested again with what it showed: the program, the account, the model and the effort, each left
 * out for a first screen.
 */
final class StartMenuRequest extends TerminalRequest
{
    use ParsesOptionalInput;
    use ParsesTypingSupport;

    /**
     * The notice a terminal requests after the journal did not register its chat.
     */
    public const string NOT_REGISTERED = 'not-registered';

    /**
     * The notice a terminal requests after its Start was refused because the choices changed.
     */
    public const string CHANGED = 'changed';

    /**
     * The notice a terminal requests after its Start was refused because a choice is not offered.
     */
    public const string REFUSED = 'refused';

    /**
     * The notices a terminal may request the screen to show.
     */
    private const array NOTICES = [
        self::NOT_REGISTERED,
        self::CHANGED,
        self::REFUSED,
    ];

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
            'isGitRepository' => $this->optionalString('git')->isSameAs(Option::fromText('yes')),
        ]);
    }

    /**
     * The notice the terminal requests the screen to show, or an empty string when it requests none.
     */
    public function notice(): string
    {
        $notice = $this->optionalString('notice')->getOrElse('');

        if (in_array($notice, self::NOTICES, true)) {
            return $notice;
        }

        return '';
    }
}
