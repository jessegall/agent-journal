<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Drivers\Contracts\DisposableAgent;
use App\Engine\Drivers\Exceptions\DisposableAgentRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Terminals\Commands\ChooseTerminalMenuLine\ChooseTerminalMenuLineCommand;
use Domain\Terminals\Commands\ForgetTerminalMenu\ForgetTerminalMenuCommand;
use Domain\Terminals\Dto\MenuChoiceReply;
use Domain\Terminals\Models\TerminalMenu;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Psr\Log\LoggerInterface;

/**
 * The menu navigator: a disposable agent that reads one menu the journal does not know and names the line to take.
 */
final class NavigateMenu implements Job, ShouldBeUnique, ShouldQueue
{
    /**
     * The agent takes some ten seconds, so it runs with the workers for long work and holds no ordinary job.
     */
    public string $connection = 'images';

    /**
     * The queue those workers read.
     */
    public string $queue = 'images';

    /**
     * It is tried once: a person answers a menu nobody chose a line of.
     */
    public int $tries = 1;

    /**
     * How long, in seconds, it may take.
     */
    public int $timeout = 80;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 170;

    /**
     * @param  string  $terminalMenuId
     * @param  string  $userId  the actor id of the user whose accounts may answer
     */
    public function __construct(
        public readonly string $terminalMenuId,
        public readonly string $userId,
    ) {}

    /**
     * A menu is asked about once at a time.
     */
    public function uniqueId(): string
    {
        return $this->terminalMenuId;
    }

    /**
     * Another worker may build the image of the agent at this moment.
     *
     * @return list<class-string>
     */
    public function middleware(): array
    {
        return [ReturnWhileImageIsBuilt::class];
    }

    /**
     * Keeps the line the agent names. Without an account or an answer the menu is forgotten, so a later showing can ask
     * again.
     */
    public function handle(CommandBus $commands, DisposableAgent $disposableAgent, LoggerInterface $log): void
    {
        foreach (TerminalMenu::findById($this->terminalMenuId) as $menu) {
            $reply = $this->replyTo($menu, $disposableAgent, $log);

            if ($reply->isEmpty()) {
                $commands->dispatch(new ForgetTerminalMenuCommand($menu->id));
            }

            foreach ($reply as $choice) {
                $commands->dispatch(new ChooseTerminalMenuLineCommand($menu->id, $choice->chosenLine()));
            }
        }
    }

    /**
     * What the agent chose; none when no account gave an answer.
     *
     * @param  TerminalMenu  $menu
     * @param  DisposableAgent  $disposableAgent
     * @param  LoggerInterface  $log
     * @return Option<MenuChoiceReply>
     */
    private function replyTo(TerminalMenu $menu, DisposableAgent $disposableAgent, LoggerInterface $log): Option
    {
        $requestKey = new Some("terminal-menu:{$menu->id}:{$menu->asked_at->getTimestamp()}");
        $prompt = self::promptOf($menu);

        try {
            return $disposableAgent->ask($prompt, MenuChoiceReply::class, $requestKey, new Some($this->userId));
        } catch (DisposableAgentRefused $refused) {
            $log->warning('A menu in a terminal was left to a person.', [
                'menu' => $menu->id,
                'reason' => $refused->getMessage(),
                RecordSystemLogEntryData::COULD_NOT_WORK => true,
            ]);

            return new None();
        }
    }

    /**
     * What the agent is given: what to do, and the lines of the menu as JSON, each under its number.
     */
    private static function promptOf(TerminalMenu $menu): string
    {
        $numbered = array_combine(range(1, count($menu->lines)), $menu->lines);
        $lines = json_encode($numbered, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return __('terminals.prompts.navigate_menu', ['lines' => $lines]);
    }
}
