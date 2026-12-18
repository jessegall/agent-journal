<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Enums\StartNotice;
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
     * What the request names: the program, account, model and effort each empty when it names none, any other choice
     * left out.
     */
    public function selection(): StartSelection
    {
        return StartSelection::from([
            'program' => $this->optionalString('program')->getOrElse(''),
            'account' => $this->optionalString('account')->getOrElse(''),
            'model' => $this->optionalString('model')->getOrElse(''),
            'effort' => $this->optionalString('effort')->getOrElse(''),
            'wake' => $this->optionalString('wake'),
            'tabChoices' => StartSelection::tabChoicesIn($this->all()),
            'canType' => $this->canType(),
            'skip' => $this->optionalString('skip'),
            'name' => $this->optionalString('name'),
            'folder' => $this->optionalString('folder')->getOrElse('here'),
            'isGitRepository' => $this->optionalString('git')->isSameAs(Option::fromText('yes')),
        ]);
    }

    /**
     * The notice the terminal requests the screen to show; none when it requests none, or one the screen does not know.
     *
     * @return Option<StartNotice>
     */
    public function notice(): Option
    {
        return $this->optionalString('notice')->flatMap(self::startNoticeOf(...));
    }

    /**
     * The start notice of that name; none when no notice has it.
     *
     * @param  string  $name
     * @return Option<StartNotice>
     */
    private static function startNoticeOf(string $name): Option
    {
        return Option::fromValue(StartNotice::tryFrom($name));
    }
}
