<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Sessions\Commands\StartFreshSession\StartFreshSessionCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\RecordReaderData;
use App\Http\Dialogs\AgentFilesDialog;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentSwitchReader;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Support\AgentFactWriter;
use Illuminate\Container\Container;

/**
 * An agent as the reader beside its list shows it, built from the model.
 */
final class AgentReaderData extends RecordReaderData
{
    /**
     * The agent with a line on how to give it work, the model and the effort it runs on, and the version of its
     * instructions and skills.
     */
    public static function fromAgent(Agent $agent): RecordReaderData
    {
        $reader = self::titled($agent->name)
            ->withIcon(Icon::Agents)
            ->withMeta(__('agents.from_agent.with_meta', ['number' => $agent->number]))
            ->withField(__('agents.reader.runs_on'), AgentFactWriter::lineOf($agent->asResource()))
            ->withSettings([
                ...self::settingsOf($agent->asResource()),
                ...self::tasksSwitchOf($agent),
                ...self::startSwitchesOf($agent->asResource()),
            ]);

        // A native child is only shown, as its parent's driver runs it.
        if ($agent->isNative()) {
            $reader = $reader->withBody(__('agents.reader.native_body', ['name' => $agent->name]));
        }

        return self::withFiles($reader, $agent->findPublication())
            ->withSectionWhenSet(__('agents.reader.account'), self::accountLinesOf($agent))
            ->withSectionWhenSet(__('agents.reader.family'), self::familyLinesOf($agent))
            ->withSectionWhenSet(__('agents.reader.waiting'), self::deliveryLinesOf($agent))
            ->withSectionWhenSet(__('agents.reader.sessions'), self::sessionLinesOf($agent))
            ->withSectionWhenSet(__('agents.reader.files'), self::scratchLinesOf($agent));
    }

    /**
     * For an agent without an account, a line that says so for each provider it can go on with, with its button.
     *
     * @param  Agent  $agent
     * @return list<ReaderLineData>
     */
    private static function accountLinesOf(Agent $agent): array
    {
        $text = __('agents.reader.no_account');

        foreach (AccountlessAgentData::of($agent->id) as $accountless) {
            if ($accountless->actions === []) {
                return [ReaderLineData::withLineUnder($text, __('agents.reader.no_account_line'))];
            }

            return array_map(ReaderLineData::ofAction($text, ?), $accountless->actions);
        }

        return [];
    }

    /**
     * The reader with the version of the instructions and skills the agent uses, the one it waits for and why its delivery
     * failed, each when there is one.
     *
     * @param  RecordReaderData  $reader
     * @param  Option<AgentPublication>  $publication
     * @return RecordReaderData
     */
    private static function withFiles(RecordReaderData $reader, Option $publication = new None()): RecordReaderData
    {
        $numberInUse = $publication->flatMap(self::numberInUseOf(...));

        $numberWaiting = $publication->flatMap(
            static fn (AgentPublication $publication): Option => $publication->waitingNumber($numberInUse),
        );

        $failure = $publication->flatMap(self::deliveryFailureOf(...));

        return $reader
            ->withFieldWhenSet(__('agents.reader.files_in_use'), $numberInUse->map(self::versionLabelOf(...)))
            ->withFieldWhenSet(__('agents.reader.files_waiting'), $numberWaiting->map(self::versionLabelOf(...)))
            ->withFieldWhenSet(__('agents.reader.delivery'), $failure->map(self::failureLabel(...)));
    }

    /**
     * A line for each delivery of messages the agent did not take yet.
     *
     * @param  Agent  $agent
     * @return list<ReaderLineData>
     */
    private static function deliveryLinesOf(Agent $agent): array
    {
        $deliveries = TurnDelivery::query()->forActorId($agent->actor_id)->unsettled()->get();

        return array_values(array_map(self::deliveryLineOf(...), $deliveries->all()));
    }

    /**
     * A line for each session of the agent, the one it used last first.
     *
     * @param  Agent  $agent
     * @return list<ReaderLineData>
     */
    private static function sessionLinesOf(Agent $agent): array
    {
        $sessions = AgentSession::query()->forActorId($agent->actor_id)->lastUsedFirst()->get();

        return array_values(array_map(self::sessionLineOf(...), $sessions->all()));
    }

    /**
     * The line of the folder the agent has for itself; none before it has one.
     *
     * @param  Agent  $agent
     * @return list<ReaderLineData>
     */
    private static function scratchLinesOf(Agent $agent): array
    {
        $scratch = ScratchVolume::query()->forActorId($agent->actor_id)->option();

        return [...$scratch->map(self::scratchFolderLineOf(...))];
    }

    /**
     * The agent's model and effort, each a dropdown of the values its driver offers, the agent's own marked.
     *
     * @param  AgentContract  $agent
     * @return list<ReaderSettingData>
     */
    private static function settingsOf(AgentContract $agent): array
    {
        if (! $agent->hasChoosableSettings()) {
            return [];
        }

        $provider = new ($agent->driver::provider())();

        return [
            self::settingOf(__('agents.reader_model'), $agent->id, 'model', $agent->model, $provider->models()->all()),
            self::settingOf(__('agents.reader_effort'), $agent->id, 'effort', $agent->effort, $provider->models()->efforts()),
        ];
    }

    /**
     * The switch that says whether the agent takes new tasks; none for a native agent, which is never handed one.
     *
     * @param  Agent  $agent
     * @return list<ReaderSettingData>
     */
    private static function tasksSwitchOf(Agent $agent): array
    {
        if ($agent->isNative()) {
            return [];
        }

        $choices = [];

        foreach ([true, false] as $isOn) {
            $label = $isOn ? __('agents.reader.takes_tasks') : __('agents.reader.takes_no_tasks');

            $action = PageActionData::ofCommand($label, UpdateAgentCommand::class, $agent->id, [
                'takesNewTasks' => (int) $isOn,
            ]);

            $choices[] = ReaderChoiceData::ofAction($action, $isOn === $agent->takes_new_tasks);
        }

        return [ReaderSettingData::switchOf(__('agents.reader.takes_tasks'), $choices)];
    }

    /**
     * The switch for starting agents, with the settings that count while it is on.
     *
     * @param  AgentContract  $agent
     * @return list<ReaderSettingData>
     */
    private static function startSwitchesOf(AgentContract $agent): array
    {
        $reader = Container::getInstance()->make(AgentSwitchReader::class);

        foreach ($reader->switchesOf($agent) as $switches) {
            $below = $switches->isStarting ? $switches->whileStarting : [];

            return [$switches->starting, ...$below, ...$switches->apart];
        }

        return [];
    }

    /**
     * One setting of the agent with a choice for each value its driver offers, the current one marked.
     *
     * @param  string  $title
     * @param  string  $agentId
     * @param  string  $setting
     * @param  DriverModel|DriverEffort  $current
     * @param  list<DriverModel|DriverEffort>  $offered
     * @return ReaderSettingData
     */
    private static function settingOf(
        string $title,
        string $agentId,
        string $setting,
        DriverModel|DriverEffort $current,
        array $offered,
    ): ReaderSettingData {
        $choices = [];

        foreach ($offered as $value) {
            $key = $value->key();

            $action = PageActionData::ofCommand($value->label(), UpdateAgentCommand::class, $agentId, [
                $setting => $key,
            ]);

            $isCurrent = $key === $current->key();

            $choices[] = ReaderChoiceData::ofAction($action, $isCurrent);
        }

        return ReaderSettingData::from([
            'title' => $title,
            'choices' => $choices,
        ]);
    }

    /**
     * The agent's own folder, with the Delete that first shows what is in it.
     */
    private static function scratchFolderLineOf(ScratchVolume $scratch): ReaderLineData
    {
        $name = __('agents.reader.own_folder');

        $action = AgentFilesDialog::openActionOf($scratch->id);

        return ReaderLineData::withAction($name, __('agents.reader.own_folder_note'), $action);
    }

    /**
     * Messages the agent did not take: why its start failed and Resume, or, for messages a turn may have handed over
     * before it ended, that the conversation shows whether the agent got them.
     */
    private static function deliveryLineOf(TurnDelivery $delivery): ReaderLineData
    {
        $count = count($delivery->message_ids);
        $label = trans_choice('agents.reader.waiting_messages', $count);

        if ($delivery->status->is(TurnDeliveryStatus::Sending)) {
            return ReaderLineData::withNote($label, __('agents.reader.waiting_uncertain'));
        }

        $reason = $delivery->reason->getOrElse(__('agents.reader.waiting_reason'));

        $action = PageActionData::ofCommand(
            __('agents.reader.resume'),
            ResumeTurnDeliveryCommand::class,
            $delivery->id,
            ['version' => $delivery->version],
        );

        return ReaderLineData::withAction($label, $reason, $action);
    }

    /**
     * A saved session of the agent: its driver, the commands its image offered and when it was last used,
     * with Start fresh, which forgets it once confirmed.
     */
    private static function sessionLineOf(AgentSession $session): ReaderLineData
    {
        $providerClass = $session->driver::provider();
        $driver = new $providerClass()->label();
        $commands = $session->driver_image->flatMap(self::commandsOf(...));

        $imageStatus = $session->driver_image
            ->flatMap(static fn (DriverImageData $image): Option => self::imageBlockLabel($image->resumeBlock));

        $lastUsed = __('agents.reader.session_used', ['time' => $session->updated_at?->since()]);

        $pieces = [...$imageStatus, ...$commands, $lastUsed];

        $note = implode(' ', $pieces);

        $values = [
            'session' => $session->id,
            'version' => $session->version,
        ];

        $action = PageActionData::ofCommand(
            __('agents.reader.start_fresh'),
            StartFreshSessionCommand::class,
            $session->actor_id,
            $values,
        )
            ->withConfirm(__('agents.reader.start_fresh_confirm', ['driver' => $driver]));

        return ReaderLineData::withAction($driver, $note, $action);
    }

    /**
     * The reason the conversation still uses its previous image.
     *
     * @param  ImageResumeBlock  $reason
     * @return Option<string>
     */
    private static function imageBlockLabel(ImageResumeBlock $reason): Option
    {
        return match ($reason) {
            ImageResumeBlock::None => new None(),
            ImageResumeBlock::VersionChanged => new Some(__('agents.reader.image_version_changed')),
            ImageResumeBlock::VersionUnknown => new Some(__('agents.reader.image_version_unknown')),
            ImageResumeBlock::ResumeFailed => new Some(__('agents.reader.image_resume_failed')),
        };
    }

    /**
     * The commands an image offered, as a short line; none when it offered none.
     *
     * @param  DriverImageData  $receipt
     * @return Option<string>
     */
    private static function commandsOf(DriverImageData $receipt): Option
    {
        if ($receipt->commands === []) {
            return new None();
        }

        $line = __('agents.reader.session_commands', ['names' => implode(', ', $receipt->commands)]);

        return new Some($line);
    }

    /**
     * The number of the version the agent has in use.
     *
     * @param  AgentPublication  $publication
     * @return Option<int>
     */
    private static function numberInUseOf(AgentPublication $publication): Option
    {
        return $publication->numberInUse();
    }

    /**
     * Why the last delivery failed.
     *
     * @param  AgentPublication  $publication
     * @return Option<string>
     */
    private static function deliveryFailureOf(AgentPublication $publication): Option
    {
        return $publication->delivery_failure;
    }

    /**
     * Version and its number.
     */
    private static function versionLabelOf(int $number): string
    {
        return __('agents.reader.version', ['number' => $number]);
    }

    /**
     * The notice of a failed delivery, without the reason the disk gave.
     */
    private static function failureLabel(): string
    {
        return __('agents.reader.delivery_failed');
    }

    /**
     * The way back from a child agent: its parent, or that it was deleted, and the main agent above that one; none for
     * a main agent.
     *
     * @param  Agent  $agent
     * @return list<ReaderLineData>
     */
    private static function familyLinesOf(Agent $agent): array
    {
        if ($agent->start_type->isEmpty()) {
            return [];
        }

        $parent = $agent->findParent();

        if ($parent->isEmpty()) {
            return [ReaderLineData::withLineUnder(__('agents.reader.parent'), __('agents.reader.parent_removed'))];
        }

        $mainAgent = Agent::query()->above($agent->actor_id)->main()->option()
            ->filterNot(static fn (Agent $main): bool => $agent->parent_id->isSameAs(Option::fromValue($main->id)));

        return [
            ...$parent->map(self::wayTo(?, 'agents.reader.parent')),
            ...$mainAgent->map(self::wayTo(?, 'agents.reader.main_agent')),
        ];
    }

    /**
     * The agent as a line that opens it, with what it is to the child agent under its name.
     */
    private static function wayTo(Agent $agent, string $relation): ReaderLineData
    {
        return ReaderLineData::linkingTo($agent->familyLabel(), __($relation), $agent->address());
    }
}
