<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Bus\CommandBus;
use App\Engine\Drivers\Contracts\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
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
     * Takes the line to type next in the driver of the run, once: the model first, as another model brings an effort of its
     * own.
     *
     * @param  DriverRun  $run
     * @return Option<string>
     */
    public function takeFor(DriverRun $run): Option
    {
        foreach (TerminalChat::query()->forRun($run->id)->option() as $chat) {
            return $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))
                ->filter(static fn (AgentContract $agent): bool => is_a($agent->driver, TerminalDriver::class, true))
                ->flatMap(fn (AgentContract $agent): Option => $this->takeLine($chat, $agent));
        }

        return new None();
    }

    /**
     * The next line for the agent in the chat; what was typed is forgotten once the driver runs on what was chosen.
     *
     * @param  TerminalChat  $chat
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    private function takeLine(TerminalChat $chat, AgentContract $agent): Option
    {
        $choice = UsedChoiceData::ofAgent($agent);
        $used = $agent->usedChoice->getOrElse($choice);

        $isNewModel = $choice->model !== $used->model;

        if (! $isNewModel && $choice->effort === $used->effort) {
            $this->forgetTyped($chat);

            return new None();
        }

        if ($isNewModel && ! $chat->typed_model->isSameAs(new Some($choice->model))) {
            $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id, new Some($choice->model)));

            return new Some($agent->driver::modelLine($choice->model));
        }

        $effort = new Some($choice->effort);

        if ($chat->typed_effort->isSameAs($effort)) {
            return new None();
        }

        $this->commands->dispatch(new RecordTypedSettingsCommand($chat->id, $chat->typed_model, $effort));

        return new Some($agent->driver::effortLine($choice->effort));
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
