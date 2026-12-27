<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\CommandBus;
use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Terminals\Commands\RecordTypedSettings\RecordTypedSettingsCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Writes the lines that have the driver of a terminal go on with the model and the effort chosen in the journal.
 */
final readonly class SettingsLineWriter
{
    public function __construct(private AgentsApi $agents, private CommandBus $commands) {}

    /**
     * Takes the line to type next in the driver of the run, once: the model first, as another model brings an effort and a
     * window of its own.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    public function takeFor(string $runId): Option
    {
        foreach (TerminalChat::query()->forRun($runId)->option() as $chat) {
            foreach ($this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id)) as $agent) {
                if (is_a($agent->driver, TerminalDriver::class, true)) {
                    return $this->takeLine($chat, $agent, $agent->driver);
                }
            }
        }

        return new None();
    }

    /**
     * The next line for the agent in the chat. The driver runs on what was typed last, which it reports only later. Once
     * it reports what was chosen, the typed values are forgotten.
     *
     * @param  TerminalChat  $chat
     * @param  AgentContract  $agent
     * @param  class-string<TerminalDriver>  $driver
     * @return Option<string>
     */
    private function takeLine(TerminalChat $chat, AgentContract $agent, string $driver): Option
    {
        $model = $agent->model->key();
        $effort = $agent->effort->key();

        foreach ($agent->usedChoice as $used) {
            if ($chat->typed_model->getOrElse($used->model) !== $model) {
                $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id, new Some($model)));

                return new Some($driver::modelLine($model));
            }

            if (! self::runsOnEffort($chat, $used, $agent)) {
                $typed = new RecordTypedSettingsCommand($chat->id, $chat->typed_model, new Some($effort));

                $this->commands->dispatch($typed);

                return new Some($driver::effortLine($effort));
            }
        }

        $window = self::newWindowOf($chat, $agent, $driver);

        if ($window->isEmpty() && self::reportsChoice($agent)) {
            $this->forgetTyped($chat);
        }

        return $window->flatMap($this->takeWindowLine($chat, ?, $driver));
    }

    /**
     * Whether the driver runs on the effort chosen for the agent. Another model that was typed brought an effort of its
     * own.
     */
    private static function runsOnEffort(TerminalChat $chat, UsedChoiceData $used, AgentContract $agent): bool
    {
        if ($chat->typed_effort->isDefined()) {
            return $chat->typed_effort->isSameAs(new Some($agent->effort->key()));
        }

        return self::isChosenFor($used, $agent);
    }

    /**
     * Whether the driver reports the model and the effort chosen for the agent, or reported none yet.
     */
    private static function reportsChoice(AgentContract $agent): bool
    {
        return $agent->usedChoice->filterNot(self::isChosenFor(?, $agent))->isEmpty();
    }

    /**
     * Whether the model and the effort the driver reported are those chosen for the agent.
     */
    private static function isChosenFor(UsedChoiceData $used, AgentContract $agent): bool
    {
        return $used->model === $agent->model->key() && $used->effort === $agent->effort->key();
    }

    /**
     * The window chosen for the agent, when its driver compacts at another one. While nobody knows at which one it does,
     * that is every window but the driver's own.
     *
     * @param  TerminalChat  $chat
     * @param  AgentContract  $agent
     * @param  class-string<TerminalDriver>  $driver
     * @return Option<int>
     */
    private static function newWindowOf(TerminalChat $chat, AgentContract $agent, string $driver): Option
    {
        $provider = new ($driver::provider())();
        $window = $provider->fittingCompactWindow($agent->model, $agent->compactWindow);

        $running = $chat->typed_compact_window->orElse($agent->usedCompactWindow)->getOrElse(0);

        return Option::when($running !== $window, $window);
    }

    /**
     * Takes the line that sets the window; none for a driver that has no such line.
     *
     * @param  TerminalChat  $chat
     * @param  int  $window
     * @param  class-string<TerminalDriver>  $driver
     * @return Option<string>
     */
    private function takeWindowLine(TerminalChat $chat, int $window, string $driver): Option
    {
        $line = $driver::compactWindowLine($window);

        if ($line->isDefined()) {
            $this->commands->dispatch(new RecordTypedSettingsCommand(
                $chat->id,
                $chat->typed_model,
                $chat->typed_effort,
                new Some($window),
            ));
        }

        return $line;
    }

    /**
     * Forgets what was typed, so the same choice is typed again when it is made once more.
     */
    private function forgetTyped(TerminalChat $chat): void
    {
        $typed = [$chat->typed_model, $chat->typed_effort, $chat->typed_compact_window];

        if (array_any($typed, static fn (Option $one): bool => $one->isDefined())) {
            $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id));
        }
    }
}
