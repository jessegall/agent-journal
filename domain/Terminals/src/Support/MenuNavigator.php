<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Terminals\Commands\AskAboutTerminalMenu\AskAboutTerminalMenuCommand;
use Domain\Terminals\Commands\FinishTerminalMenu\FinishTerminalMenuCommand;
use Domain\Terminals\Dto\TerminalScreen;
use Domain\Terminals\Enums\MenuHeader;
use Domain\Terminals\Http\Requests\TerminalSignRequest;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Models\TerminalMenu;

/**
 * Answers a terminal whose program waits on a menu nobody knows: with a line to take, with a person, or to wait.
 */
final readonly class MenuNavigator
{
    /**
     * What a terminal does when only a person can answer.
     */
    private const string PERSON = 'person';

    /**
     * What it does while an agent still chooses.
     */
    private const string WAIT = 'wait';

    /**
     * What it does when Escape closes the menu.
     */
    private const string ESCAPE = 'escape';

    public function __construct(private CommandBus $commands, private MenuGuard $guard) {}

    /**
     * The header of the answer to the sign; none for one that names no menu. What a terminal says became of a menu is
     * kept first.
     *
     * @param  TerminalChat  $chat
     * @param  DriverRunContract  $run
     * @param  TerminalSignRequest  $request
     * @return array<string, string>
     */
    public function headersFor(TerminalChat $chat, DriverRunContract $run, TerminalSignRequest $request): array
    {
        $provider = new ($run->driver::provider())();
        $program = $provider->key();

        $this->keepResult($program, $run, $request);

        foreach ($request->screen() as $screen) {
            return self::headerOf($screen->name, $this->answerTo($screen, $chat, $program));
        }

        foreach ($request->waitingMenu() as $name) {
            return self::headerOf($name, $this->keptAnswer($program, $name));
        }

        return [];
    }

    /**
     * Keeps what the terminal saw after it pressed a line.
     */
    private function keepResult(string $program, DriverRunContract $run, TerminalSignRequest $request): void
    {
        foreach ($request->menuResult() as $result) {
            foreach (TerminalMenu::query()->named($program, $request->finishedMenu())->option() as $menu) {
                $this->commands->dispatch(new FinishTerminalMenuCommand($menu->id, $run->origin(), $result));
            }
        }
    }

    /**
     * What to do with the menu on the screen, which an agent is asked about when only it can say and the journal may.
     */
    private function answerTo(TerminalScreen $screen, TerminalChat $chat, string $program): string
    {
        if ($this->guard->leavesToPerson($screen)) {
            return self::PERSON;
        }

        $this->commands->dispatch(new AskAboutTerminalMenuCommand($chat->id, $program, $screen));

        return $this->keptAnswer($program, $screen->name);
    }

    /**
     * What to do with the menu of the program by its name; a person for one that is not kept, as no agent answered.
     */
    private function keptAnswer(string $program, string $name): string
    {
        $menu = TerminalMenu::query()->named($program, $name)->option();

        return $menu->map($this->answerOf(...))->getOrElse(self::PERSON);
    }

    /**
     * What to do with the menu as it is kept. Its line is judged again, as the guard may know more words by now.
     */
    private function answerOf(TerminalMenu $menu): string
    {
        if ($menu->isBeingAsked()) {
            return self::WAIT;
        }

        return $menu->lineToTake()
            ->filter(fn (int $line): bool => $this->guard->permits($menu->lines, $line, $menu->has_whole_question))
            ->map(fn (int $line): string => $this->guard->isEscape($menu->lines, $line) ? self::ESCAPE : (string) $line)
            ->getOrElse(self::PERSON);
    }

    /**
     * The header that names the menu and what to do with it.
     *
     * @param  string  $name
     * @param  string  $answer
     * @return array<string, string>
     */
    private static function headerOf(string $name, string $answer): array
    {
        return [MenuHeader::Choice->value => "{$name} {$answer}"];
    }
}
