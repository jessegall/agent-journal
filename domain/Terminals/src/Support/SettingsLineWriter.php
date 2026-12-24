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
     * Takes the line to type next in the driver of the run, once: the model first, as another model brings an effort of
     * its own.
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
     * The next line for the agent in the chat; what was typed is forgotten once the driver runs on what was chosen.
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
        $used = $agent->usedChoice;
        $isNewModel = $used->filter(static fn (UsedChoiceData $one): bool => $one->model !== $model)->isDefined();
        $isNewEffort = $used->filter(static fn (UsedChoiceData $one): bool => $one->effort !== $effort)->isDefined();

        if (! $isNewModel && ! $isNewEffort) {
            $this->forgetTyped($chat);

            return new None();
        }

        if ($isNewModel && ! $chat->typed_model->isSameAs(new Some($model))) {
            $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id, new Some($model)));

            return new Some($driver::modelLine($model));
        }

        if ($chat->typed_effort->isSameAs(new Some($effort))) {
            return new None();
        }

        $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id, $chat->typed_model, new Some($effort)));

        return new Some($driver::effortLine($effort));
    }

    /**
     * Forgets what was typed, so the same choice is typed again when it is made once more.
     */
    private function forgetTyped(TerminalChat $chat): void
    {
        if ($chat->typed_model->isDefined() || $chat->typed_effort->isDefined()) {
            $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id));
        }
    }
}
