<?php

declare(strict_types=1);

namespace Domain\Terminals\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonInterface;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Models\Project;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\AllowTerminalRestartData;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\RefuseTerminalChatContinuationData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Data\TerminalMachineData;
use Domain\Terminals\Data\TerminalStartFailureData;
use Domain\Terminals\Dto\AtPreviousHost;
use Domain\Terminals\Dto\ClosedTerminal;
use Domain\Terminals\Dto\TerminalRegistration;
use Domain\Terminals\Enums\AccountChangeWait;
use Domain\Terminals\Enums\CutOffCause;
use Domain\Terminals\Events\TerminalAccountChangeMoved;
use Domain\Terminals\Events\TerminalChatConnectionRenewed;
use Domain\Terminals\Events\TerminalChatContinuationAllowed;
use Domain\Terminals\Events\TerminalChatContinuationEnded;
use Domain\Terminals\Events\TerminalChatContinuationRequested;
use Domain\Terminals\Events\TerminalChatCreated;
use Domain\Terminals\Events\TerminalChatDisconnected;
use Domain\Terminals\Events\TerminalChatReconnected;
use Domain\Terminals\Events\TerminalCopyRemade;
use Domain\Terminals\Events\TerminalNeeded;
use Domain\Terminals\Events\TerminalQuestionEnded;
use Domain\Terminals\Events\TerminalQuestionOpened;
use Domain\Terminals\Events\TerminalSettingsTyped;
use Domain\Terminals\Events\TerminalStartFailed;
use Domain\Terminals\Events\TerminalStartHeldBack;
use Domain\Terminals\Events\TerminalStartWanted;
use Domain\Terminals\Events\TerminalTurnCutOff;
use Domain\Terminals\Events\TerminalWantedBack;
use Domain\Terminals\Exceptions\TerminalChatContinuationRefused;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Exceptions\TerminalRegistrationRefused;
use Domain\Terminals\Models\Concerns\Api\TerminalChatRelationApi;
use Domain\Terminals\Resources\TerminalChatResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A chat started in a linked folder on a user's machine: the agent in it, the inbox the owner and the agent talk in,
 * the project and the run its driver reports to.
 *
 * @property string $id
 * @property string $owner_id
 * @property string $agent_actor_id
 * @property string $inbox_id
 * @property string $project_id
 * @property string $driver_run_id
 * @property string $start_code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_connected
 * @property Carbon $connected_until
 * @property int $version
 * @property ClearableOption<string> $continue_code
 * @property ClearableOption<string> $continue_secret_digest
 * @property ClearableOption<string> $continue_machine
 * @property ClearableOption<string> $continue_until
 * @property bool $is_continue_allowed
 * @property bool $skips_permissions
 * @property bool $can_type
 * @property ClearableOption<string> $parent_actor_id
 * @property ClearableOption<string> $copy_branch
 * @property bool $is_in_copy
 * @property ClearableOption<string> $typed_model
 * @property ClearableOption<string> $typed_effort
 * @property ClearableOption<string> $offline_since
 * @property ClearableOption<int> $typed_compact_window
 * @property ClearableOption<string> $open_question
 * @property bool $has_terminal_window
 * @property ClearableOption<string> $registration_digest
 * @property ClearableOption<string> $registered_run_id
 * @property int $copies_remade
 * @property bool $ends_with_report
 * @property ClearableOption<string> $machine_mark
 * @property bool $works_without_terminal
 * @property bool $runs_without_terminal
 * @property ClearableOption<string> $start_wanted_since
 * @property ClearableOption<string> $start_failure
 * @property bool $is_wanted_back
 * @property ClearableOption<string> $machine_name
 * @property bool $needs_terminal
 * @property ClearableOption<string> $start_stopped_since
 * @property ClearableOption<string> $held_run_id
 * @property bool $has_own_flags
 * @property ClearableOption<AccountChangeWait> $account_change_wait
 * @property ClearableOption<string> $restart_digest
 * @property ClearableOption<string> $restart_until
 * @property bool $is_start_asked
 * @property bool $awaits_first_start
 * @property ClearableOption<string> $linked_folder
 * @property bool $is_started_by_program
 * @property bool $awaits_first_sign
 * @property int $lost_starts
 * @property ClearableOption<string> $machine_start
 * @property-read Models\Actor $agentActor
 * @property-read DriverRun $driverRun
 * @property-read Inbox $inbox
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> askingUser()
 * @method static \App\Engine\Domains\ModelQuery<static> changingAccount()
 * @method static \App\Engine\Domains\ModelQuery<static> connected()
 * @method static \App\Engine\Domains\ModelQuery<static> forAgent(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAgentInFolder(string $actorId, string $folder)
 * @method static \App\Engine\Domains\ModelQuery<static> forAgents(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forChildrenOfAny(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forOwner(string $ownerId)
 * @method static \App\Engine\Domains\ModelQuery<static> forOwnerOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRun(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRunOrFolder(\App\Engine\Sessions\Contracts\DriverRunContract $run)
 * @method static \App\Engine\Domains\ModelQuery<static> goneAt(\Carbon\CarbonInterface $time, bool $checkMachines)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> inInboxes(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inLinkedFolder()
 * @method static \App\Engine\Domains\ModelQuery<static> latestUsed(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $id, string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofChildrenOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofRunInTerminal(\App\Engine\Sessions\Contracts\DriverRunContract $run)
 * @method static \App\Engine\Domains\ModelQuery<static> onBranches(list<string> $branches)
 * @method static \App\Engine\Domains\ModelQuery<static> onOwnMachine()
 * @method static \App\Engine\Domains\ModelQuery<static> outlivedAt(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> overdueForFirstStart()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> quietAt(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> reportingGoneSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> runningSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> runningWithoutTerminal()
 * @method static \App\Engine\Domains\ModelQuery<static> signedAfter(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> silentSinceTakenAt(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForFirstStart()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOn(string $machineDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingToContinue()
 * @method static \App\Engine\Domains\ModelQuery<static> wantingStart()
 * @method static \App\Engine\Domains\ModelQuery<static> wantingStartOn(string $machineDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> withStartCode(string $startCode)
 * @method static \App\Engine\Domains\ModelQuery<static> withTerminalWindow()
 *
 * @mixin \Eloquent
 */
#[Table('terminal_chats')]
final class TerminalChat extends RootModel
{
    use TerminalChatRelationApi;

    /**
     * How long a chat counts as connected after the last sign from its driver.
     */
    public const int QUIET_MINUTES = 2;

    /**
     * How long the run of a quiet chat stays open for its terminal to come back, as after a sleep or a lost network,
     * before it counts as gone.
     */
    public const int RETURN_MINUTES = 10;

    public const int MACHINE_RETURN_DAYS = 7;

    /**
     * How long a terminal waits for the owner to allow it to take up the chat.
     */
    public const int CONTINUE_MINUTES = 10;

    /**
     * How long a terminal has to be closed before its agent may start without one, so closing and opening it again
     * changes nothing.
     */
    public const int REOPEN_SECONDS = 60;

    /**
     * How long a run a program took has to give its first sign before its start counts as lost.
     */
    public const int FIRST_SIGN_SECONDS = 60;

    /**
     * The seconds within which a program that lives gives its next sign.
     */
    public const int SIGN_SECONDS = 30;

    /**
     * After how many lost starts in a row none is made again by itself.
     */
    private const int LOST_START_LIMIT = 3;

    /**
     * The start level of a Journal CLI that names none.
     */
    public const int OLDEST_START_LEVEL = 1;

    /**
     * The start level a Journal CLI needs to start a chat that never had a program.
     */
    private const int NEW_CHAT_START_LEVEL = 2;

    /**
     * The most characters kept of why an agent could not go on.
     */
    /**
     * How long a first start waits for a program.
     */
    private const int FIRST_START_HOURS = 24;

    private const int FAILURE_LIMIT = 200;

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'is_connected' => true,
        'version' => 1,
        'is_continue_allowed' => false,
        'skips_permissions' => false,
        'can_type' => true,
        'is_in_copy' => false,
        'copies_remade' => 0,
        'has_terminal_window' => true,
        'ends_with_report' => false,
        // Only the version before this one reads it, while an update runs.
        'works_without_terminal' => true,
        'runs_without_terminal' => false,
        'is_wanted_back' => false,
        'is_start_asked' => false,
        'awaits_first_start' => false,
        'is_started_by_program' => false,
        'needs_terminal' => false,
        'has_own_flags' => false,
        'awaits_first_sign' => false,
        'lost_starts' => 0,
    ];

    /**
     * What its user typed for the model, since when it is offline, what its driver asks, what its terminal
     * registered with and whether its work ends with a report are internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = [
        'typed_model',
        'typed_effort',
        'typed_compact_window',
        'offline_since',
        'open_question',
        'restart_digest',
        'restart_until',
        'registration_digest',
        'registered_run_id',
        'ends_with_report',
        'machine_mark',
        'start_wanted_since',
        'start_stopped_since',
        'held_run_id',
        'start_failure',
        'is_wanted_back',
        'is_start_asked',
        'machine_name',
        'needs_terminal',
        'awaits_first_sign',
        'lost_starts',
    ];

    /**
     * {@inheritDoc}
     *
     * @column offline_since \App\Engine\Options\ClearableOption<string>
     * @column continue_code \App\Engine\Options\ClearableOption<string>
     * @column continue_secret_digest \App\Engine\Options\ClearableOption<string>
     * @column continue_machine \App\Engine\Options\ClearableOption<string>
     * @column continue_until \App\Engine\Options\ClearableOption<string>
     * @column typed_model \App\Engine\Options\ClearableOption<string>
     * @column typed_effort \App\Engine\Options\ClearableOption<string>
     * @column typed_compact_window \App\Engine\Options\ClearableOption<int>
     * @column open_question \App\Engine\Options\ClearableOption<string>
     * @column registration_digest \App\Engine\Options\ClearableOption<string>
     * @column registered_run_id \App\Engine\Options\ClearableOption<string>
     * @column machine_mark \App\Engine\Options\ClearableOption<string>
     * @column machine_start \App\Engine\Options\ClearableOption<string>
     * @column start_wanted_since \App\Engine\Options\ClearableOption<string>
     * @column start_stopped_since \App\Engine\Options\ClearableOption<string>
     * @column held_run_id \App\Engine\Options\ClearableOption<string>
     * @column start_failure \App\Engine\Options\ClearableOption<string>
     * @column machine_name \App\Engine\Options\ClearableOption<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_connected' => 'boolean',
            'connected_until' => 'datetime',
            'machine_start' => ClearableOption::class,
            'offline_since' => ClearableOption::class,
            'version' => 'integer',
            'continue_code' => ClearableOption::class,
            'continue_secret_digest' => ClearableOption::class,
            'continue_machine' => ClearableOption::class,
            'continue_until' => ClearableOption::class,
            'account_change_wait' => ClearableOption::asCast(AccountChangeWait::class),
            'restart_digest' => ClearableOption::class,
            'restart_until' => ClearableOption::class,
            'is_continue_allowed' => 'boolean',
            'skips_permissions' => 'boolean',
            'can_type' => 'boolean',
            'is_in_copy' => 'boolean',
            'parent_actor_id' => ClearableOption::class,
            'has_terminal_window' => 'boolean',
            'ends_with_report' => 'boolean',
            'copy_branch' => ClearableOption::class,
            'typed_model' => ClearableOption::class,
            'typed_effort' => ClearableOption::class,
            'typed_compact_window' => ClearableOption::class,
            'open_question' => ClearableOption::class,
            'registration_digest' => ClearableOption::class,
            'registered_run_id' => ClearableOption::class,
            'machine_mark' => ClearableOption::class,
            'works_without_terminal' => 'boolean',
            'runs_without_terminal' => 'boolean',
            'start_wanted_since' => ClearableOption::class,
            'start_stopped_since' => ClearableOption::class,
            'held_run_id' => ClearableOption::class,
            'start_failure' => ClearableOption::class,
            'is_wanted_back' => 'boolean',
            'is_start_asked' => 'boolean',
            'awaits_first_start' => 'boolean',
            'is_started_by_program' => 'boolean',
            'linked_folder' => ClearableOption::class,
            'machine_name' => ClearableOption::class,
            'needs_terminal' => 'boolean',
            'has_own_flags' => 'boolean',
            'awaits_first_sign' => 'boolean',
            'lost_starts' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new chat of the owner with the agent in the project, in the inbox and reporting to the run.
     *
     * @param  Actor  $owner
     * @param  ProjectContract  $project
     * @param  Actor  $agent
     * @param  InboxContract  $inbox
     * @param  DriverRunContract  $run
     * @param  CreateTerminalChatData  $data
     * @param  Option<TerminalRegistration>  $registration  none for an agent no terminal registered
     * @param  Option<string>  $machineMark  what names the machine of the terminal; none for an older one
     * @param  Option<string>  $machineName  what its user calls that machine
     * @param  Option<string>  $linkedFolder
     * @return self
     */
    public static function create(
        Actor $owner,
        ProjectContract $project,
        Actor $agent,
        InboxContract $inbox,
        DriverRunContract $run,
        CreateTerminalChatData $data,
        Option $registration = new None(),
        Option $machineMark = new None(),
        Option $machineName = new None(),
        Option $linkedFolder = new None(),
    ): self {
        $chat = new self();

        $chat->setProject($project);
        $chat->setAgentActor($agent);
        $chat->setInbox($inbox);

        $chat->fillFromData($data);

        $chat->driver_run_id = $run->id;

        $chat->owner_id = $owner->actorId();

        foreach ($machineMark as $mark) {
            $chat->machine_mark = new Some($mark);
        }

        foreach ($machineName as $name) {
            $chat->machine_name = new Some($name);
        }

        foreach ($linkedFolder as $folder) {
            $chat->linked_folder = new Some($folder);
        }

        foreach ($registration as $registered) {
            $chat->keepRegistration($registered);
        }

        $chat->connected_until = now()->addMinutes(self::QUIET_MINUTES);

        $chat->save();

        $chat->raise(
            new TerminalChatCreated($chat->id, $agent->actorId(), $inbox->id, $project->id, $data->tabChoices),
        );

        return $chat;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the chat connected for a while longer after a sign from its driver. Only the first sign after a quiet time
     * raises the event, as the others change nothing anybody sees.
     */
    public function renewConnection(): void
    {
        $wasOpen = $this->isOpen();

        $this->connected_until = now()->addMinutes(self::QUIET_MINUTES);
        $this->awaits_first_sign = false;
        $this->lost_starts = 0;

        $this->save();

        if (! $wasOpen) {
            $this->raise(new TerminalChatConnectionRenewed($this->id, $this->agent_actor_id));
        }
    }

    /**
     * Keeps the model, the effort and the window the journal typed in the driver, which has not reported them yet. Raises
     * the event for it.
     *
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<int>  $compactWindow
     * @return void
     */
    public function recordTypedSettings(
        Option $model = new None(),
        Option $effort = new None(),
        Option $compactWindow = new None(),
    ): void {
        $this->forgetTypedSettings();

        $model->forAll(fn (string $model) => $this->typed_model = new Some($model));
        $effort->forAll(fn (string $effort) => $this->typed_effort = new Some($effort));
        $compactWindow->forAll(fn (int $window) => $this->typed_compact_window = new Some($window));

        $this->save();

        $this->raise(new TerminalSettingsTyped($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Keeps what the driver asks its user in the terminal, in place of an earlier question. Raises the event for it.
     */
    public function openQuestion(string $question): void
    {
        $this->open_question = new Some(Str::squish($question));

        $this->save();

        $this->raise(new TerminalQuestionOpened(
            $this->id,
            $this->agent_actor_id,
            $this->project_id,
            $this->inbox_id,
        ));
    }

    /**
     * Ends the question the driver asked its user in the terminal; nothing changes when none is open. Raises the event
     * for it.
     */
    public function endQuestion(): void
    {
        if ($this->open_question->isEmpty()) {
            return;
        }

        $this->open_question->clear();

        $this->save();

        $this->raise(new TerminalQuestionEnded(
            $this->id,
            $this->agent_actor_id,
            $this->project_id,
            $this->inbox_id,
        ));
    }

    /**
     * Marks the chat offline: its driver closed or went quiet, and the work for its agent waits. Nothing for one that
     * is offline.
     */
    public function disconnect(): void
    {
        if (! $this->is_connected) {
            return;
        }

        $this->is_connected = false;
        $this->is_wanted_back = false;
        $this->awaits_first_sign = false;
        $this->offline_since = now()->toIso8601String();

        $this->open_question->clear();
        $this->account_change_wait->clear();

        $this->save();

        $this->raise(new TerminalChatDisconnected($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Keeps what its terminal waits for before it goes on with the account chosen for the agent. Raises the event for it.
     *
     * @param  Option<AccountChangeWait>  $wait
     */
    public function waitToChangeAccount(Option $wait = new None()): void
    {
        $this->account_change_wait = $wait;

        if (! $this->isDirty()) {
            return;
        }

        $this->save();

        $this->raise(TerminalAccountChangeMoved::of($this->asResource()));
    }

    /**
     * Raises that the turn of its agent was cut off.
     */
    public function reportCutOffTurn(CutOffCause $cause): void
    {
        $this->raise(new TerminalTurnCutOff($this->id, $this->agent_actor_id, $cause));
    }

    /**
     * Lets its terminal start again with the code of the digest, for a while.
     */
    public function allowRestart(AllowTerminalRestartData $data): void
    {
        $this->restart_digest = new Some($data->codeDigest);
        $this->restart_until = new Some(now()->addMinutes(self::CONTINUE_MINUTES)->toIso8601String());

        $this->save();
    }

    /**
     * Waits for the owner to allow a terminal to take up the chat, which is offline, unless it is the one that had it and
     * starts again with its code. Raises the event for it.
     *
     * @param  RequestTerminalChatContinuationData  $data
     * @param  Option<string>  $restartDigest
     * @param  Option<string>  $machineMark
     * @param  Option<string>  $machineStart
     */
    public function requestToContinue(
        RequestTerminalChatContinuationData $data,
        Option $restartDigest = new None(),
        Option $machineMark = new None(),
        Option $machineStart = new None(),
    ): void {
        $this->assertOffline();

        $isRestart = $this->mayRestartWith($restartDigest);

        foreach ($machineMark as $mark) {
            foreach ($machineStart as $start) {
                $isRestart = $isRestart || ($this->machine_mark->filter(static fn (string $value): bool => $value === $mark)->isDefined()
                    && $this->machine_start->filter(static fn (string $value): bool => $value !== $start)->isDefined());
            }
        }

        $this->clearAll($this->restart_digest, $this->restart_until);

        $this->fillFromData($data);

        $this->is_continue_allowed = $isRestart;
        $this->continue_until = now()->addMinutes(self::CONTINUE_MINUTES)->toIso8601String();

        $this->save();

        $this->raise(new TerminalChatContinuationRequested(
            $this->id,
            $this->agent_actor_id,
            $this->project_id,
            $this->inbox_id,
        ));
    }

    /**
     * Lets the terminal whose request the owner saw take up the chat; refused when another request came in since. Raises
     * the event for it.
     */
    public function allowContinuation(AllowTerminalChatContinuationData $data): void
    {
        $this->assertRequested();
        $this->assertSameRequest($data->continueCode);

        $this->is_continue_allowed = true;

        $this->save();

        $this->raise(new TerminalChatContinuationAllowed(
            $this->id,
            $this->agent_actor_id,
            $this->project_id,
            $this->inbox_id,
        ));
    }

    /**
     * Refuses the terminal whose request the owner saw, which reads that as it asks again; refused when another request
     * came in since. Raises the event for it.
     */
    public function refuseContinuation(RefuseTerminalChatContinuationData $data): void
    {
        $this->assertRequested();
        $this->assertSameRequest($data->continueCode);

        // The digest stays, so the terminal can still ask and finds that it was refused.
        $this->clearAll($this->continue_code, $this->continue_machine, $this->continue_until);

        $this->endContinuation();
    }

    /**
     * Ends the wait of the terminal with this secret, also when it was allowed and did not come; nothing changes when
     * another terminal waits, or none. Raises the event for it.
     */
    public function withdrawContinuation(string $secretDigest): void
    {
        if ($this->continue_until->isEmpty() || ! $this->hasContinueSecret($secretDigest)) {
            return;
        }

        $this->clearContinuation();

        $this->endContinuation();
    }

    /**
     * Binds the chat to the new run of the terminal that was allowed, the same agent and inbox, and counts a new version.
     * Raises the event for it.
     *
     * @param  DriverRunContract  $run
     * @param  ContinuationProofData  $proof
     * @param  TerminalRegistration  $registration
     * @param  Option<string>  $machineMark
     * @param  Option<string>  $linkedFolder
     * @return void
     */
    public function reconnect(
        DriverRunContract $run,
        ContinuationProofData $proof,
        TerminalRegistration $registration,
        Option $machineMark = new None(),
        Option $linkedFolder = new None(),
    ): void {
        $this->assertOffline();
        $this->assertNotRefused($proof);
        $this->assertRequested();
        $this->assertAllowedFor($proof);

        $this->switchRun($run);

        $this->keepRegistration($registration);

        $this->is_connected = true;
        $this->runs_without_terminal = false;

        $this->start_wanted_since->clear();
        $this->start_failure->clear();
        $this->machine_mark->clear();

        $this->is_start_asked = false;

        $this->needs_terminal = false;
        // The terminal reports its flags again for this run.
        $this->has_own_flags = false;

        // The terminal named its machine when it asked to go on.
        foreach ($this->continue_machine as $name) {
            $this->machine_name = new Some($name);
        }

        foreach ($machineMark as $mark) {
            $this->machine_mark = new Some($mark);
        }

        $this->linked_folder->clear();

        foreach ($linkedFolder as $folder) {
            $this->linked_folder = new Some($folder);
        }

        $this->forgetTypedSettings();

        $this->offline_since->clear();

        $this->connected_until = now()->addMinutes(self::QUIET_MINUTES);
        $this->version += 1;

        $this->clearContinuation();

        $this->save();

        $this->raise(new TerminalChatReconnected($this->id, $this->agent_actor_id, $run->id));
    }

    /**
     * Binds the chat of an agent whose program ended to the run it is started again with. Raises the event for it.
     */
    public function startAgain(DriverRunContract $run): void
    {
        $this->assertOffline();

        $this->skips_permissions = $this->skipsPermissionsNow();

        $this->switchRun($run);

        // Its first run held no session that a later start could go on with.
        if ($this->awaits_first_start) {
            $this->held_run_id->clear();
        }

        $this->is_connected = true;
        $this->runs_without_terminal = $this->launcherActorId()->isEmpty();

        $this->start_wanted_since->clear();
        $this->start_stopped_since->clear();

        $this->is_start_asked = false;
        $this->awaits_first_start = false;

        $this->forgetTypedSettings();

        $this->offline_since->clear();

        $this->connected_until = now()->addMinutes(self::QUIET_MINUTES);
        $this->version += 1;

        $this->save();

        $this->raise(new TerminalChatReconnected($this->id, $this->agent_actor_id, $run->id));
    }

    /**
     * Keeps that the program which took the start has yet to give its first sign.
     */
    public function awaitFirstSign(): void
    {
        $this->awaits_first_sign = true;

        $this->save();
    }

    /**
     * Keeps that the run a program took gave a sign.
     */
    public function keepFirstSign(): void
    {
        $this->awaits_first_sign = false;
        $this->lost_starts = 0;

        $this->save();
    }

    /**
     * Takes back a start no program made, which is wanted again until too many in a row were lost, when the reason is
     * kept instead. Raises the event for either.
     */
    public function loseStart(TerminalStartFailureData $failure): void
    {
        // A first start holds no earlier session, and stays a first start.
        $this->awaits_first_start = $this->held_run_id->isEmpty();
        $this->awaits_first_sign = false;
        $this->lost_starts += 1;
        $this->version += 1;

        if ($this->lost_starts < self::LOST_START_LIMIT) {
            $this->start_wanted_since = new Some(now()->toIso8601String());

            $this->save();

            $this->raise(new TerminalStartWanted($this->id, $this->agent_actor_id, $this->inbox_id));

            return;
        }

        $this->lost_starts = 0;
        $this->start_failure = new Some($failure->reason);

        $this->save();

        $this->raise(new TerminalStartFailed($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Takes away why the last start failed, so the next one is made.
     */
    public function forgetStartFailure(): void
    {
        $this->start_failure->clear();

        $this->save();
    }

    /**
     * Keeps why the journal would not start the waiting work, which is not asked again. Raises the event for it.
     */
    public function refuseStart(TerminalStartFailureData $failure): void
    {
        if ($this->start_wanted_since->isEmpty()) {
            return;
        }

        $this->start_failure = new Some(Str::limit(Str::squish($failure->reason), self::FAILURE_LIMIT));

        $this->start_wanted_since->clear();

        $this->is_start_asked = false;

        $this->save();

        $this->raise(new TerminalStartFailed($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Forgets that work waits for it to start.
     */
    public function forgetWantedStart(): void
    {
        $this->start_wanted_since->clear();

        $this->is_start_asked = false;

        $this->save();
    }

    /**
     * Ends the start that waits; only a new message starts it from here on.
     */
    public function stopWantedStart(): void
    {
        $this->start_wanted_since->clear();

        $this->start_stopped_since = new Some(now()->toIso8601String());

        $this->save();
    }

    /**
     * Keeps that work waits for the agent without a terminal, so the next program on its machine may start it; nothing
     * when it may not go on without one. Raises the event for it.
     */
    public function wantStart(): void
    {
        $this->start_stopped_since->clear();

        if (! $this->mayWantStart() || $this->start_wanted_since->isDefined()) {
            return;
        }

        $this->start_wanted_since = new Some(now()->toIso8601String());

        $this->save();

        $this->raise(new TerminalStartWanted($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Raises that the Journal CLI that asked for starts on its machine is too old for this one.
     */
    public function holdBackStart(): void
    {
        $this->raise(new TerminalStartHeldBack($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Keeps that the owner asked for the agent to go on without a terminal at once on the machine, an earlier failed
     * start forgotten; refused when it cannot. Raises the event for it.
     */
    public function askStartByHand(TerminalMachineData $machine): void
    {
        $this->machine_mark = new Some($machine->machineMark);

        $this->start_failure->clear();
        $this->start_stopped_since->clear();

        if (! $this->isContinuableByHand() || ! $this->mayStartWithoutTerminal()) {
            throw TerminalChatRefused::changed();
        }

        $this->is_start_asked = true;
        $this->start_wanted_since = new Some(now()->toIso8601String());

        $this->save();

        $this->raise(new TerminalStartWanted($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Whether a start can be wanted without an open terminal.
     */
    private function mayWantStart(): bool
    {
        return $this->mayStartWithoutTerminal() || $this->waitsForOneOpening();
    }

    /**
     * Has a chat that never started wait for a program of its machine once more. Raises the event for it.
     */
    public function wantFirstStart(): void
    {
        if (! $this->awaits_first_start) {
            return;
        }

        $this->start_failure->clear();
        $this->start_stopped_since->clear();

        $this->start_wanted_since = new Some(now()->toIso8601String());

        $this->save();

        $this->raise(new TerminalStartWanted($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Keeps that no program ran yet for its agent: a program of its machine gives it the first. Raises the event for it.
     */
    public function awaitFirstStart(): void
    {
        $this->awaits_first_start = true;
        $this->is_started_by_program = true;
        $this->is_connected = false;
        $this->runs_without_terminal = true;
        $this->offline_since = new Some(now()->toIso8601String());
        $this->start_wanted_since = new Some(now()->toIso8601String());

        $this->save();

        $this->raise(new TerminalStartWanted($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Keeps what names the machine of its terminal, for one that did not say so at its start; nothing once it did.
     */
    public function recordMachine(TerminalMachineData $machine): void
    {
        if (! $this->is_connected || ($this->machine_mark->isDefined() && $this->machine_start->isDefined())) {
            return;
        }

        if ($this->machine_mark->isDefined() && $machine->machineStart->isEmpty()) {
            return;
        }

        if ($this->machine_mark->filter(static fn (string $mark): bool => $mark !== $machine->machineMark)->isDefined()) {
            return;
        }

        $this->machine_mark = new Some($machine->machineMark);

        foreach ($machine->machineStart as $start) {
            $this->machine_start = new Some($start);
        }

        foreach ($machine->machineName as $given) {
            $this->machine_name = new Some($given);
        }

        $this->save();
    }

    /**
     * Keeps that its user started the driver with flags of their own.
     */
    public function noteOwnFlags(): void
    {
        $this->has_own_flags = true;

        $this->save();
    }

    /**
     * Keeps that the agent without a terminal needed it, which a terminal that opens ends. Raises the event for it.
     */
    public function needTerminal(): void
    {
        if ($this->needs_terminal) {
            return;
        }

        $this->needs_terminal = true;

        $this->save();

        $this->raise(new TerminalNeeded($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Keeps that a terminal asks for the chat of an agent that runs without one; nothing otherwise. Raises the event
     * for it.
     */
    public function wantBack(): void
    {
        if (! $this->is_connected || ! $this->runs_without_terminal) {
            return;
        }

        $this->is_wanted_back = true;

        $this->save();

        $this->raise(new TerminalWantedBack($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * Keeps why the agent could not go on without a terminal, after which its work waits for one; nothing for a chat
     * whose program runs in a terminal. Raises the event for it.
     */
    public function recordStartFailure(TerminalStartFailureData $failure): void
    {
        if (! $this->runs_without_terminal) {
            return;
        }

        $this->start_failure = new Some(Str::limit(Str::squish($failure->reason), self::FAILURE_LIMIT));

        $this->start_wanted_since->clear();

        $this->is_start_asked = false;

        $this->save();

        $this->raise(new TerminalStartFailed($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    // ----------[ Relations ]----------

    /**
     * The agent actor of the terminal chat.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function agentActor(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class);
    }

    /**
     * The inbox of the terminal chat.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * The project of the terminal chat.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The driver run of the terminal chat.
     *
     * @return BelongsTo<DriverRun, $this>
     */
    public function driverRun(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether it waited longer for its first start than a start waits.
     */
    private function isOverdueForFirstStart(): bool
    {
        return $this->start_wanted_since
            ->filter(static fn (string $since): bool => Carbon::parse($since)
                ->lessThan(now()->subHours(self::FIRST_START_HOURS)))
            ->isDefined();
    }

    /**
     * Whether the chat is offline and its agent can start again: through its launcher, or without one as a program without
     * a terminal. One that is only quiet may still come back, and a second driver beside it would write in the same folder.
     */
    public function canStartAgain(): bool
    {
        if ($this->is_connected || $this->worksOnMachine()) {
            return false;
        }

        if ($this->awaits_first_start) {
            return $this->isWaitingForFirstStart() && ! $this->isOverdueForFirstStart();
        }

        if ($this->launcherActorId()->isEmpty()) {
            // A terminal that waits for its user's Allow goes first.
            return $this->mayStartWithoutTerminal() && $this->isLongEnoughClosed() && ! $this->isAskedFor();
        }

        return $this->hasConnectedLauncher();
    }

    /**
     * Whether work for its agent starts it again once the program that runs now has ended.
     */
    public function startsAgainOnceEnded(): bool
    {
        if ($this->worksOnMachine()) {
            return false;
        }

        if ($this->launcherActorId()->isDefined()) {
            return $this->hasConnectedLauncher();
        }

        return $this->isStartableWithoutTerminal() && ! $this->has_own_flags;
    }

    /**
     * Whether the agent of the chat may go on without a terminal once it is offline: a terminal of a user ran it on a
     * machine that is known.
     */
    public function mayStartWithoutTerminal(): bool
    {
        return ! $this->is_connected
            && $this->launcherActorId()->isEmpty()
            && $this->isStartableWithoutTerminal()
            && ! $this->worksOnMachine();
    }

    /**
     * The machine a start of the closed chat waits for; none while no start waits.
     *
     * @return Option<string>
     */
    public function machineToStartOn(): Option
    {
        if ($this->start_wanted_since->isEmpty() || $this->is_connected) {
            return new None();
        }

        return $this->machine_mark->map(static fn (string $mark): string => $mark);
    }

    /**
     * Whether it is a chat a user opened in a terminal of their own, which only they close and open.
     */
    public function isInUsersTerminal(): bool
    {
        return $this->has_terminal_window
            && ! $this->runs_without_terminal
            && $this->launcherActorId()->isEmpty()
            && $this->machine_mark->isEmpty();
    }

    /**
     * Whether the journal starts its agent again when it drops out: not in a user's own terminal, and not when it goes on
     * by itself because its program ended without a failure.
     */
    public function isRestartedWhenDroppedOut(): bool
    {
        $goesOnByItself = ! $this->driverRun->has_failed && $this->goesOnAfterCutOff();

        return ! $this->isInUsersTerminal()
            && ! $goesOnByItself
            && ! $this->worksOnMachine()
            && $this->start_stopped_since->isEmpty();
    }

    /**
     * Whether a new try could start its ended program now: through its connected launcher, or on its known machine while
     * no start is asked for already.
     */
    public function isStartableByNewTry(): bool
    {
        if ($this->is_connected) {
            return false;
        }

        if ($this->launcherActorId()->isDefined()) {
            return $this->hasConnectedLauncher();
        }

        return $this->has_terminal_window && $this->machine_mark->isDefined() && $this->start_wanted_since->isEmpty();
    }

    /**
     * Whether the program of its run came as far as a turn.
     */
    public function hasBegunTurn(): bool
    {
        return $this->driverRun->turn()->lastId()->isDefined();
    }

    /**
     * Whether its program ended a turn and began no next one, so nothing is lost with it.
     */
    public function isBetweenTurns(): bool
    {
        return $this->hasBegunTurn() && ! $this->driverRun->is_in_turn;
    }

    /**
     * Whether its agent goes on by itself once its program ends, as that cuts off a turn and the agent may work without a
     * terminal. It also answers while the chat still counts as connected.
     */
    public function goesOnAfterCutOff(): bool
    {
        return $this->launcherActorId()->isEmpty()
            && $this->isStartableWithoutTerminal()
            && ! $this->worksOnMachine()
            && $this->driverRun->turn()->isUnfinished();
    }

    /**
     * Whether the chat has been closed for as long as a user needs to open it again. A program without a terminal that
     * ended is closed at once, and so is one its owner asked to go on.
     */
    public function isLongEnoughClosed(): bool
    {
        return $this->startsAtOnce() || $this->isOfflineSince(now()->subSeconds(self::REOPEN_SECONDS));
    }

    /**
     * Whether it had a terminal of its own that is closed now, with no agent going on without one.
     */
    public function isLeftByItsTerminal(): bool
    {
        return ! $this->is_connected
            && $this->has_terminal_window
            && ! $this->runs_without_terminal
            && ! $this->worksOnMachine();
    }

    /**
     * Whether its terminal is closed and its owner could have it go on without one: a chat of a terminal of their own,
     * which no other terminal asks for.
     */
    public function isContinuableByHand(): bool
    {
        return ! $this->is_connected
            && $this->launcherActorId()->isEmpty()
            && $this->has_terminal_window
            && ! $this->worksOnMachine()
            && ! $this->isAskedFor();
    }

    /**
     * The agent whose terminal starts its program, which only a chat without a window of its own has.
     *
     * @return Option<string>
     */
    public function launcherActorId(): Option
    {
        if ($this->has_terminal_window) {
            return new None();
        }

        return $this->parent_actor_id->map(static fn (string $actorId): string => $actorId);
    }

    /**
     * The run whose session the chat goes on from: its run once the driver reported from it, else the last one that did,
     * so a start that never came up leaves the session where it was.
     */
    public function sessionRunId(): string
    {
        if ($this->driverRun->skips_permissions->isDefined()) {
            return $this->driver_run_id;
        }

        return $this->held_run_id->getOrElse($this->driver_run_id);
    }

    /**
     * Whether a terminal asks to take the chat up, and its request is still open.
     */
    public function isAskedFor(): bool
    {
        return $this->continue_until
            ->filter(static fn (string $until): bool => Carbon::parse($until)->isFuture())
            ->isDefined();
    }

    /**
     * Whether it runs without a terminal while its program still asks for permissions.
     */
    public function asksWithoutTerminal(): bool
    {
        return $this->runs_without_terminal && ! $this->skips_permissions;
    }

    /**
     * Whether it would work without its terminal once a terminal of this version has opened it, as its machine is not
     * known yet.
     */
    public function waitsForOneOpening(): bool
    {
        return ! $this->is_connected
            && $this->has_terminal_window
            && $this->launcherActorId()->isEmpty()
            && $this->machine_mark->isEmpty();
    }

    /**
     * The start level a Journal CLI needs to start the agent.
     */
    public function neededStartLevel(): int
    {
        if ($this->awaits_first_start) {
            return self::NEW_CHAT_START_LEVEL;
        }

        return self::OLDEST_START_LEVEL;
    }

    /**
     * The time in seconds from which the closed chat may start without a terminal.
     */
    public function startableFrom(): int
    {
        $closedAt = $this->offline_since
            ->map(static fn (string $since): int => (int) strtotime($since))
            ->getOrElse(0);

        if ($this->startsAtOnce()) {
            return $closedAt;
        }

        return $closedAt + self::REOPEN_SECONDS;
    }

    /**
     * Whether a terminal requested to take up the chat and its owner has not allowed it yet.
     */
    public function isWaitingForOwner(): bool
    {
        return $this->isRequested() && ! $this->is_continue_allowed;
    }

    /**
     * Whether the chat waits for its user: until a terminal may go on with it, or for an answer in the terminal.
     */
    public function isWaitingForUser(): bool
    {
        return $this->isWaitingForOwner() || $this->open_question->isDefined();
    }

    /**
     * Whether a terminal waited to take up the chat for as long as it may, and still stands there.
     */
    public function isWaitOver(): bool
    {
        return $this->continue_until->isDefined() && ! $this->isRequested();
    }

    /**
     * Whether it is the terminal with this proof that waits, and no later one.
     */
    public function isWaitingWith(ContinuationProofData $proof): bool
    {
        return $this->isWaitingForOwner() && $this->hasContinueSecret($proof->secretDigest);
    }

    /**
     * Whether the owner allowed a terminal to take up the chat, which has not come yet.
     */
    public function isTerminalComing(): bool
    {
        return $this->isRequested() && $this->is_continue_allowed;
    }

    /**
     * Whether a terminal has the chat open: it is connected and its driver gave a sign within the quiet minutes.
     */
    public function isOpen(): bool
    {
        return $this->is_connected && $this->connected_until->isFuture();
    }

    /**
     * Whether a program that took its start has yet to give a sign, and gave no reason for failing.
     */
    public function isAwaitingFirstSign(): bool
    {
        return $this->awaits_first_sign && $this->start_failure->isEmpty();
    }

    /**
     * Whether a program took its start so long before the time, and no sign of it came since.
     */
    public function isSilentSinceTakenAt(CarbonInterface $time): bool
    {
        return $this->is_connected
            && $this->awaits_first_sign
            && $this->connected_until->lessThan(self::latestSilentTakeAt($time));
    }

    /**
     * Whether the chat is still connected and has been quiet for so long at the time that its terminal is gone.
     */
    public function isGoneAt(CarbonInterface $time): bool
    {
        if (! $this->is_connected) {
            return false;
        }

        $deadline = $this->returnDeadline($time);

        return $this->connected_until->lessThan($deadline);
    }

    /**
     * Whether the program of the chat has ended, or has been quiet for so long at the time that it is gone.
     */
    public function isStoppedAt(CarbonInterface $time): bool
    {
        return ! $this->is_connected || $this->isGoneAt($time);
    }

    /**
     * Whether a connected machine has this chat's current run.
     */
    public function worksOnMachine(): bool
    {
        return MachineAgent::query()->forRun($this->driver_run_id)->exists();
    }

    /**
     * Whether the program of the chat is gone since the time or longer.
     */
    public function isOfflineSince(CarbonInterface $time): bool
    {
        return ! $this->is_connected
            && $this->offline_since->filter($time->gte(?))->isDefined();
    }

    /**
     * Whether the chat is connected on the run, and not on a later one.
     */
    public function isConnectedOn(string $runId): bool
    {
        return $this->is_connected && $this->driver_run_id === $runId;
    }

    /**
     * Whether the driver runs on the account, the model and the effort chosen for the agent; not while it reported none.
     */
    public function runsOnChoiceOf(AgentContract $agent): bool
    {
        $isOnAccount = $agent->usedChoice
            ->filter(static fn (UsedChoiceData $used): bool => $used->accountId === $agent->accountId)
            ->isDefined();

        return $isOnAccount && $this->runsOnModelOf($agent) && $this->runsOnEffortOf($agent);
    }

    /**
     * Whether it is known on which model the driver runs: what was typed last, or else what it reported.
     */
    public function knowsModelOf(AgentContract $agent): bool
    {
        return $this->typed_model->isDefined() || $agent->usedChoice->isDefined();
    }

    /**
     * Whether the driver runs on the model chosen for the agent, by what was typed last or else by what it reported.
     */
    public function runsOnModelOf(AgentContract $agent): bool
    {
        $reported = $agent->usedChoice->map(static fn (UsedChoiceData $used): string => $used->model);

        return $this->typed_model->orElse($reported)->isSameAs(new Some($agent->model->key()));
    }

    /**
     * Whether the driver runs on the effort chosen for the agent, by what was typed last or else by what it reported.
     * Another model that was typed brought an effort of its own.
     */
    public function runsOnEffortOf(AgentContract $agent): bool
    {
        $model = $agent->model->key();

        $reported = $agent->usedChoice
            ->filter(static fn (UsedChoiceData $used): bool => $used->model === $model)
            ->map(static fn (UsedChoiceData $used): string => $used->effort);

        return $this->typed_effort->orElse($reported)->isSameAs(new Some($agent->effort->key()));
    }

    /**
     * Counts a copy of the project its machine made anew for it.
     */
    public function recordRemadeCopy(): void
    {
        $this->copies_remade += 1;

        $this->save();

        $this->raise(new TerminalCopyRemade($this->id, $this->agent_actor_id, $this->inbox_id));
    }

    /**
     * What decides whether its agent can go on without a terminal.
     */
    public function asClosedTerminal(): ClosedTerminal
    {
        return new ClosedTerminal(
            $this->id,
            $this->owner_id,
            $this->driver_run_id,
            $this->has_own_flags,
            $this->machine_mark,
            $this->isContinuableByHand(),
        );
    }

    /**
     * What names the copy it has now, another one once that is made anew.
     */
    public function copyId(): string
    {
        return "{$this->id}:{$this->copies_remade}";
    }

    /**
     * Whether it works in a copy of the project that is its own: a branch of its own, or one the user chose at the start,
     * not the copy of the agent that started it.
     */
    public function hasOwnCopy(): bool
    {
        return $this->copy_branch->isDefined() || ($this->is_in_copy && $this->has_terminal_window);
    }

    /**
     * Whether the chat still is as the place has it, and its agent can start there again.
     */
    public function mayResumeAt(AtPreviousHost $place): bool
    {
        return $this->version === $place->version
            && $this->driver_run_id === $place->lastRunId
            && $this->canStartAgain();
    }

    /**
     * Whether the terminal has its run by this registration, so it may have that run once more.
     */
    public function isRegisteredBy(TerminalRegistration $registration): bool
    {
        return $this->is_connected
            && $this->registration_digest->isSameAs(new Some($registration->digest))
            && $this->registered_run_id->isSameAs(new Some($this->driver_run_id));
    }

    // ----------[ Getters ]----------

    /**
     * The key of the linked folder it works in, on its machine.
     */
    public function placeKey(): string
    {
        return implode(' ', [...$this->machine_mark, $this->project_id, ...$this->linked_folder]);
    }

    /**
     * Whether no program ran yet for its agent and one is still waited for.
     */
    public function isWaitingForFirstStart(): bool
    {
        return $this->awaits_first_start && $this->start_wanted_since->isDefined();
    }

    /**
     * Whether a program of the linked folder may give its agent the next run: the first runs only in the folder the user
     * picked.
     *
     * @param  Option<string>  $folder
     * @return bool
     */
    public function mayStartIn(Option $folder = new None()): bool
    {
        return ! $this->awaits_first_start || $this->linked_folder->isSameAs($folder);
    }

    /**
     * Whether its agent skips permission questions now. The mode its last run was seen in may only take that away: Codex
     * names its freest mode in a sandbox too.
     */
    public function skipsPermissionsNow(): bool
    {
        foreach ($this->driverRun->skips_permissions as $skips) {
            return $this->skips_permissions && $skips;
        }

        return $this->skips_permissions;
    }

    /**
     * The run of the terminal that sends its registration again; refused for another registration, and once the chat went
     * on in another run or its terminal is gone.
     */
    public function runIdFor(TerminalRegistration $registration): string
    {
        $this->assertRegisteredBy($registration);

        return $this->driver_run_id;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TerminalChatResource
    {
        return TerminalChatResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a registration other than the one of the chat as it stands.
     */
    private function assertRegisteredBy(TerminalRegistration $registration): void
    {
        if (! $this->isRegisteredBy($registration)) {
            throw TerminalRegistrationRefused::alreadyUsed();
        }
    }

    /**
     * Refuses while a terminal still has the chat open.
     */
    private function assertOffline(): void
    {
        if ($this->isOpen()) {
            throw TerminalChatContinuationRefused::stillOpen();
        }
    }

    /**
     * Refuses when no terminal waits to take up the chat now.
     */
    private function assertRequested(): void
    {
        if (! $this->isRequested()) {
            throw TerminalChatContinuationRefused::notRequested();
        }
    }

    /**
     * Refuses the terminal its owner refused, of which only the digest of its secret is left.
     */
    private function assertNotRefused(ContinuationProofData $proof): void
    {
        if ($this->continue_until->isEmpty() && $this->hasContinueSecret($proof->secretDigest)) {
            throw TerminalChatContinuationRefused::refused();
        }
    }

    /**
     * Refuses to answer a request other than the one the owner saw.
     */
    private function assertSameRequest(string $shownCode): void
    {
        $isAnotherRequest = $this->continue_code->get() !== $shownCode;

        if ($isAnotherRequest) {
            throw TerminalChatContinuationRefused::anotherRequest();
        }
    }

    /**
     * Refuses a terminal the owner did not allow, that requests with another secret, or that showed another version.
     */
    private function assertAllowedFor(ContinuationProofData $proof): void
    {
        if (! $this->is_continue_allowed || ! $this->hasContinueSecret($proof->secretDigest)) {
            throw TerminalChatContinuationRefused::notAllowed();
        }

        $isWrongVersion = $this->version !== $proof->version;

        if ($isWrongVersion) {
            throw TerminalChatContinuationRefused::changed();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the terminal of its launcher is open.
     */
    private function hasConnectedLauncher(): bool
    {
        return $this->launcherActorId()
            ->filter(static fn (string $actorId): bool => self::query()->forAgent($actorId)->connected()->exists())
            ->isDefined();
    }

    /**
     * Whether it needs no time for its user to open the terminal again.
     */
    private function startsAtOnce(): bool
    {
        return $this->runs_without_terminal || $this->is_start_asked;
    }

    /**
     * Whether a program without a terminal may go on: for the terminal a user ran it in, or for one a program of the
     * machine started, on a machine that is known.
     */
    private function isStartableWithoutTerminal(): bool
    {
        return $this->start_failure->isEmpty()
            && ($this->has_terminal_window || $this->is_started_by_program)
            && $this->machine_mark->isDefined();
    }

    /**
     * Binds the chat to another run, keeping which one holds its session.
     */
    private function switchRun(DriverRunContract $run): void
    {
        $this->held_run_id = new Some($this->sessionRunId());
        $this->driver_run_id = $run->id;

        $this->machine_start->clear();

        $this->unsetRelation('driverRun');
    }

    /**
     * Keeps the registration with the run it gave.
     */
    private function keepRegistration(TerminalRegistration $registration): void
    {
        $this->registration_digest = new Some($registration->digest);
        $this->registered_run_id = new Some($this->driver_run_id);
    }

    /**
     * Whether the digest is that of the code its terminal starts again with, which has not run out.
     *
     * @param  Option<string>  $digest
     * @return bool
     */
    private function mayRestartWith(Option $digest = new None()): bool
    {
        $isInTime = $this->restart_until
            ->filter(static fn (string $until): bool => Carbon::parse($until)->isFuture())
            ->isDefined();

        return $isInTime && $digest->isDefined() && $this->restart_digest->isSameAs($digest);
    }

    /**
     * Forgets the terminal that requested to take up the chat.
     */
    private function clearContinuation(): void
    {
        $this->clearAll(
            $this->continue_code,
            $this->continue_secret_digest,
            $this->continue_machine,
            $this->continue_until,
        );

        $this->is_continue_allowed = false;
    }

    /**
     * Empties what was typed in the driver, as in one that starts anew.
     */
    private function forgetTypedSettings(): void
    {
        $this->clearAll($this->typed_model, $this->typed_effort, $this->typed_compact_window);
    }

    /**
     * Keeps that no terminal waits any more, and raises the event for it.
     */
    private function endContinuation(): void
    {
        $this->is_continue_allowed = false;

        $this->save();

        $this->raise(new TerminalChatContinuationEnded(
            $this->id,
            $this->agent_actor_id,
            $this->project_id,
            $this->inbox_id,
        ));
    }

    /**
     * The moment a chat's connection must have lasted until for its terminal to still be awaited at the time.
     */
    private static function latestReturnAt(CarbonInterface $time): CarbonInterface
    {
        return $time->copy()->subMinutes(self::RETURN_MINUTES);
    }

    /**
     * Whether the terminal that requested to take up the chat last has this secret.
     */
    private function hasContinueSecret(string $secretDigest): bool
    {
        return $this->continue_secret_digest->isSameAs(new Some($secretDigest));
    }

    /**
     * Whether a terminal requested to take up the chat and its request has not run out.
     */
    private function isRequested(): bool
    {
        $until = $this->continue_until->map(Carbon::parse(?));

        return $until->filter(static fn (Carbon $time): bool => $time->isFuture())->isDefined();
    }

    /**
     * Until when a taken chat counts as connected when its program should have given a sign by the time.
     */
    private static function latestSilentTakeAt(CarbonInterface $time): CarbonInterface
    {
        return $time->copy()->addMinutes(self::QUIET_MINUTES)->subSeconds(self::FIRST_SIGN_SECONDS);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the chats whose agent waits for its first run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingForFirstStart(Builder $query): void
    {
        $query->where('awaits_first_start', true)->wantingStart();
    }

    /**
     * Keeps the chats whose agent waited longer for its first run than a start waits, the longest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overdueForFirstStart(Builder $query): void
    {
        $query->where('awaits_first_start', true)
            ->where('start_wanted_since', '<', now()->subHours(self::FIRST_START_HOURS)->toIso8601String())
            ->oldest('start_wanted_since');
    }

    /**
     * Limits the chats to that of the run, and those of its agent in the same folder.
     *
     * @param  Builder<self>  $query
     * @param  DriverRunContract  $run
     */
    #[Scope]
    protected function forRunOrFolder(Builder $query, DriverRunContract $run): void
    {
        $finds = [self::query()->where('driver_run_id', $run->id)->select('id')->toBase()];

        foreach ($run->workingFolder as $folder) {
            $finds[] = self::query()->forAgentInFolder($run->actorId, $folder)->select('id')->toBase();
        }

        FoundByAny::keep($query, $finds);
    }

    /**
     * Limits the chats to those of the agent whose last run worked in the folder.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  string  $folder
     */
    #[Scope]
    protected function forAgentInFolder(Builder $query, string $actorId, string $folder): void
    {
        $query->forAgent($actorId)
            ->whereHas('driverRun', static fn (Builder $last) => $last->where('working_folder', $folder));
    }

    /**
     * Limits the chats to the one with the id, or the one of the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $id
     * @param  string  $inboxId
     * @return void
     */
    #[Scope]
    protected function named(Builder $query, string $id, string $inboxId): void
    {
        $query->where(static fn (Builder $named): Builder => $named->whereKey($id)->orWhere('inbox_id', $inboxId));
    }

    /**
     * Keeps the chats whose agent goes on without its terminal.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function runningWithoutTerminal(Builder $query): void
    {
        $query->where('runs_without_terminal', true);
    }

    /**
     * Limits the chats to the one of the inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     * @return void
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Limits the chats to those in one of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function inInboxes(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds);
    }

    /**
     * The chats that wait for a program on the machine of the digest to start their agent.
     *
     * @param  Builder<self>  $query
     * @param  string  $machineDigest
     * @return void
     */
    #[Scope]
    protected function wantingStartOn(Builder $query, string $machineDigest): void
    {
        $query->wantingStart()->where('machine_mark', $machineDigest);
    }

    /**
     * Limits the chats to the ones work waits for.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function wantingStart(Builder $query): void
    {
        $query->whereNotNull('start_wanted_since');
    }

    /**
     * Limits the chats to the one whose driver reports to the run.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @return void
     */
    #[Scope]
    protected function forRun(Builder $query, string $runId): void
    {
        $query->where('driver_run_id', $runId);
    }

    /**
     * Limits the chats to the connected ones on the machine, those seen last first.
     *
     * @param  Builder<self>  $query
     * @param  string  $machineDigest
     * @return void
     */
    #[Scope]
    protected function waitingOn(Builder $query, string $machineDigest): void
    {
        $query->connected()->where('machine_mark', $machineDigest)->latest('updated_at');
    }

    /**
     * Limits the chats to the connected ones.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function connected(Builder $query): void
    {
        $query->where('is_connected', true);
    }

    /**
     * Limits the chats to those whose agent goes on with another account.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function changingAccount(Builder $query): void
    {
        $query->whereNotNull('account_change_wait');
    }

    /**
     * Limits the chats to the connected ones that at the time had been quiet for so long that their terminal is gone.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     * @param  bool  $checkMachines
     * @return void
     */
    #[Scope]
    protected function goneAt(Builder $query, CarbonInterface $time, bool $checkMachines = true): void
    {
        $machineRuns = MachineAgent::query()->select('run_id');
        $terminalDeadline = self::latestReturnAt($time);

        $query->connected();

        if (! $checkMachines) {
            $query->where('connected_until', '<', $terminalDeadline)->whereNotIn('driver_run_id', $machineRuns);

            return;
        }

        $machineDeadline = $time->copy()->subDays(self::MACHINE_RETURN_DAYS);

        $query->where(self::unheardSince(?, $machineRuns, $machineDeadline, $terminalDeadline));
    }

    /**
     * Limits the chats to the connected ones of a terminal that had given no sign for their quiet time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function quietAt(Builder $query, CarbonInterface $time): void
    {
        $query->connected()
            ->where('connected_until', '<', $time)
            ->whereNotIn('driver_run_id', MachineAgent::query()->select('run_id'));
    }

    /**
     * Limits the chats to the quiet ones on a machine where another program gave a sign after their quiet time ran out.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function outlivedAt(Builder $query, CarbonInterface $time): void
    {
        $signedAfter = 'others.connected_until > terminal_chats.connected_until + make_interval(mins => ?)';

        $query->connected()
            ->where('awaits_first_sign', false)
            ->where('connected_until', '<', $time)
            ->whereNotIn('driver_run_id', MachineAgent::query()->select('run_id'))
            ->whereExists(static fn (Query\Builder $others): Query\Builder => $others->from('terminal_chats as others')
                ->whereColumn('others.machine_mark', 'terminal_chats.machine_mark')
                ->where('others.is_connected', true)
                ->whereRaw($signedAfter, [self::QUIET_MINUTES]));
    }

    /**
     * Limits the chats to those whose taken start gave no sign in time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function silentSinceTakenAt(Builder $query, CarbonInterface $time): void
    {
        $query->connected()
            ->where('awaits_first_sign', true)
            ->where('connected_until', '<', self::latestSilentTakeAt($time));
    }

    /**
     * Keeps the chats whose terminal signed for a time that lasts until after the moment.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function signedAfter(Builder $query, CarbonInterface $time): void
    {
        $query->where('connected_until', '>', $time);
    }

    /**
     * Limits the chats to the one of the agent.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @return void
     */
    #[Scope]
    protected function forAgent(Builder $query, string $actorId): void
    {
        $query->where('agent_actor_id', $actorId);
    }

    /**
     * Limits the chats to those of the owner of the agent.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forOwnerOf(Builder $query, string $actorId): void
    {
        $query->whereIn('owner_id', self::query()->forAgent($actorId)->select('owner_id'));
    }

    /**
     * Limits the chats to those of the agents.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forAgents(Builder $query, array $actorIds): void
    {
        $query->whereIn('agent_actor_id', $actorIds);
    }

    /**
     * Keeps the chats of the child agents of the agent.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function ofChildrenOf(Builder $query, string $actorId): void
    {
        $query->where('parent_actor_id', $actorId);
    }

    /**
     * Keeps the chats of the child agents of any of the agents.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forChildrenOfAny(Builder $query, array $actorIds): void
    {
        $query->whereIn('parent_actor_id', $actorIds);
    }

    /**
     * Limits the chats to those whose program runs, or ended after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function runningSince(Builder $query, CarbonInterface $time): void
    {
        $query->where(static fn (Builder $chats): Builder => $chats
            ->where('is_connected', true)
            ->orWhere('offline_since', '>', $time));
    }

    /**
     * Keeps the chats whose copy of the project is on one of the branches.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $branches
     */
    #[Scope]
    protected function onBranches(Builder $query, array $branches): void
    {
        $query->whereIn('copy_branch', $branches);
    }

    /**
     * Keeps the chats whose work ends with a report and whose program is gone since the time or longer.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function reportingGoneSince(Builder $query, CarbonInterface $time): void
    {
        $query->where('ends_with_report', true)->where('is_connected', false)->where('offline_since', '<=', $time);
    }

    /**
     * Orders the conversations by when they were last used, the latest first, and keeps the latest of them.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function latestUsed(Builder $query, int $count): void
    {
        $query->orderByDesc('updated_at')->limit($count);
    }

    /**
     * Keeps the chats of the owner.
     *
     * @param  Builder<self>  $query
     * @param  string  $ownerId
     */
    #[Scope]
    protected function forOwner(Builder $query, string $ownerId): void
    {
        $query->where('owner_id', $ownerId);
    }

    /**
     * Keeps the chats of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Keeps the chats whose agent works in the linked folder itself, without those in a copy of it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inLinkedFolder(Builder $query): void
    {
        $query->where('is_in_copy', false);
    }

    /**
     * Leaves out the chats whose agent was moved to another machine.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onOwnMachine(Builder $query): void
    {
        $query->whereNotIn('id', MachineAgent::query()->select('terminal_chat_id'));
    }

    /**
     * Keeps the chats whose terminal window a person can operate.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTerminalWindow(Builder $query): void
    {
        $query->where('has_terminal_window', true);
    }

    /**
     * Keeps the chats a terminal waits to go on with, whose owner has not allowed it yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingToContinue(Builder $query): void
    {
        $query->where('continue_until', '>', now())->where('is_continue_allowed', false);
    }

    /**
     * Keeps the chats whose driver waits for an answer of its user in the terminal.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function askingUser(Builder $query): void
    {
        $query->whereNotNull('open_question');
    }

    /**
     * Limits the chats to the one of the start code.
     *
     * @param  Builder<self>  $query
     * @param  string  $startCode
     * @return void
     */
    #[Scope]
    protected function withStartCode(Builder $query, string $startCode): void
    {
        $query->where('start_code', $startCode);
    }

    /**
     * Limits the query to the chat the run was in the terminal of: its last run, or an earlier one in the same folder.
     *
     * @param  Builder<self>  $query
     * @param  DriverRunContract  $run
     */
    #[Scope]
    protected function ofRunInTerminal(Builder $query, DriverRunContract $run): void
    {
        $query->where(static fn (Builder $chats): Builder => $chats->forRunOrFolder($run));
    }

    /**
     * Until when the chat can come back.
     */
    private function returnDeadline(CarbonInterface $time): CarbonInterface
    {
        if ($this->worksOnMachine()) {
            return $time->copy()->subDays(self::MACHINE_RETURN_DAYS);
        }

        return self::latestReturnAt($time);
    }

    /**
     * Narrows the chats to those unheard past the deadline of a machine, or of an ordinary terminal.
     *
     * @param  Builder<self>  $waiting
     * @param  ModelQuery<MachineAgent>  $machineRuns
     * @param  CarbonInterface  $machineDeadline
     * @param  CarbonInterface  $terminalDeadline
     */
    private static function unheardSince(
        Builder $waiting,
        ModelQuery $machineRuns,
        CarbonInterface $machineDeadline,
        CarbonInterface $terminalDeadline,
    ): void {
        $waiting->where('connected_until', '<', $machineDeadline)
            ->orWhere(self::unheardTerminal(?, $machineRuns, $terminalDeadline));
    }

    /**
     * Narrows the chats to ordinary ones unheard past the deadline.
     *
     * @param  Builder<self>  $ordinary
     * @param  ModelQuery<MachineAgent>  $machineRuns
     * @param  CarbonInterface  $deadline
     */
    private static function unheardTerminal(Builder $ordinary, ModelQuery $machineRuns, CarbonInterface $deadline): void
    {
        $ordinary->where('connected_until', '<', $deadline)->whereNotIn('driver_run_id', $machineRuns);
    }
}
