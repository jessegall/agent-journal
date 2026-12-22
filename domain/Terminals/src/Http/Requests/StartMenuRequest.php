<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Enums\StartNotice;
use Domain\Terminals\Http\Requests\Concerns\ParsesTypingSupport;
use Illuminate\Container\Attributes\Scoped;

/**
 * The start screen requested again with what it showed: the driver, the account, the model and the effort, each left
 * out for a first screen.
 */
#[Scoped]
final class StartMenuRequest extends TerminalRequest
{
    use ParsesOptionalInput;
    use ParsesTypingSupport;

    /**
     * What the request names: the driver, account, model and effort each none when it names none, any other choice
     * left out.
     */
    public function selection(): StartSelection
    {
        return StartSelection::ofValues($this->all(), $this->canType());
    }

    /**
     * Whether the screen stands on its own, not among the tabs of the start screen, as for journal tools.
     */
    public function isAlone(): bool
    {
        return $this->boolean('alone');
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
