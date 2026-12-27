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
                if (! is_a($agent->driver, TerminalDriver::class, true)) {
                    continue;
                }

                if (! $chat->knowsModelOf($agent)) {
                    $this->recordStart($chat, $agent);

                    return $this->takeFor($runId);
                }

                return $this->takeLine($chat, $agent, $agent->driver);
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

        if (! $chat->runsOnModelOf($agent)) {
            $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id, new Some($model)));

            return new Some($driver::modelLine($model));
        }

        if (! $chat->runsOnEffortOf($agent)) {
            $typed = new RecordTypedSettingsCommand($chat->id, $chat->typed_model, new Some($effort));

            $this->commands->dispatch($typed);

            return new Some($driver::effortLine($effort));
        }

        $window = self::newWindowOf($chat, $agent, $driver);

        if ($window->isEmpty() && self::reportsChoice($agent)) {
            $this->forgetReported($chat, $agent);
        }

        return $window->flatMap($this->takeWindowLine($chat, ?, $driver));
    }

    /**
     * Records the model and the effort a driver was started with, those chosen for the agent, as one that starts reports
     * them only later, such as Codex at its first turn.
     */
    private function recordStart(TerminalChat $chat, AgentContract $agent): void
    {
        $model = new Some($agent->model->key());
        $effort = new Some($agent->effort->key());

        $started = new RecordTypedSettingsCommand($chat->id, $model, $effort, $chat->typed_compact_window);

        $this->commands->dispatch($started);
    }

    /**
     * Whether the driver reports the model and the effort chosen for the agent.
     */
    private static function reportsChoice(AgentContract $agent): bool
    {
        return $agent->usedChoice->filter(self::isChosenFor(?, $agent))->isDefined();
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
        $window = $provider->models()->fittingCompactWindow($agent->model, $agent->compactWindow);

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
     * Forgets what was typed, so the same choice is typed again when it is made once more. A window stays until the driver
     * reported it, which it does only at its next turn.
     */
    private function forgetReported(TerminalChat $chat, AgentContract $agent): void
    {
        $compactWindow = $chat->typed_compact_window->filterNot(self::isWindowOf(?, $agent));
        $isWindowKept = $compactWindow->isSameAs($chat->typed_compact_window);

        if ($chat->typed_model->isDefined() || $chat->typed_effort->isDefined() || ! $isWindowKept) {
            $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id, compactWindow: $compactWindow));
        }
    }

    /**
     * Whether the driver reported that it compacts at the window.
     */
    private static function isWindowOf(int $window, AgentContract $agent): bool
    {
        return $agent->usedCompactWindow->isSameAs(new Some($window));
    }
}
