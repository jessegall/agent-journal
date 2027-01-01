<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\Concerns\HoldsOneTimeCode;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Events\ProjectLinkAgentsAllowed;
use Domain\Projects\Events\ProjectLinkAgentsStopped;
use Domain\Projects\Events\ProjectLinkCancelled;
use Domain\Projects\Events\ProjectLinkCreated;
use Domain\Projects\Events\ProjectLinkFilesKept;
use Domain\Projects\Events\ProjectLinkFolderUnlinked;
use Domain\Projects\Events\ProjectLinkProgramsMissing;
use Domain\Projects\Events\ProjectLinkUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectLinkRelationApi;
use Domain\Projects\Resources\ProjectLinkResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A project's link to a folder on the user's machine. It waits on a one-time code, made from its id and its time with
 * the application key so the code is never stored, until the link script reports the folder it ran in.
 *
 * @property string $id
 * @property string $project_id
 * @property ProjectLinkStatus $status
 * @property ClearableOption<string> $code_digest
 * @property Carbon $code_expires_at
 * @property ClearableOption<string> $folder
 * @property ClearableOption<string> $remote
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $key_digest
 * @property ClearableOption<string> $key_issued_at
 * @property ClearableOption<string> $machine
 * @property bool $keeps_files
 * @property ClearableOption<string> $agents_key_digest
 * @property ClearableOption<string> $agents_key_issued_at
 * @property ClearableOption<string> $programs_missing_at
 * @property ClearableOption<string> $linked_by_id
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForMachine()
 *
 * @mixin \Eloquent
 */
#[Table('project_links')]
final class ProjectLink extends ChildModel
{
    use HoldsOneTimeCode;
    use ProjectLinkRelationApi;

    private const int CODE_MINUTES = 10;

    /**
     * What the key is made from beside the link's id and its code's time, so it never equals a code.
     */
    private const string KEY_PURPOSE = 'key';

    /**
     * What the key of the agents is made from in place of it.
     */
    private const string AGENTS_KEY_PURPOSE = 'agents';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'agents_key_digest' => Option::NONE,
        'agents_key_issued_at' => Option::NONE,
        'folder' => Option::NONE,
        'key_digest' => Option::NONE,
        'key_issued_at' => Option::NONE,
        'keeps_files' => false,
        'linked_by_id' => Option::NONE,
        'machine' => Option::NONE,
        'programs_missing_at' => Option::NONE,
        'remote' => Option::NONE,
        'status' => ProjectLinkStatus::Waiting,
    ];

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'agents_key_digest' => ClearableOption::class,
            'agents_key_issued_at' => ClearableOption::class,
            'status' => ProjectLinkStatus::class,
            'code_digest' => ClearableOption::class,
            'code_expires_at' => 'datetime',
            'folder' => ClearableOption::class,
            'remote' => ClearableOption::class,
            'key_digest' => ClearableOption::class,
            'machine' => ClearableOption::class,
            'linked_by_id' => ClearableOption::class,
            'programs_missing_at' => ClearableOption::class,
            'keeps_files' => 'boolean',
            'key_issued_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, waiting on a new code.
     */
    public static function create(Project $project): self
    {
        $link = new self();

        $link->setProject($project);

        $link->code_expires_at = now();

        $link->save();

        $link->waitOnNewCode($project);

        return $link;
    }

    // ----------[ Mutations ]----------

    /**
     * Waits on a new code, which replaces any code the link waited on; the folder it is linked to keeps working until
     * another one is confirmed. Raises the event for it.
     */
    public function waitOnNewCode(Project $project): void
    {
        $this->status = ProjectLinkStatus::Waiting;
        $this->code_expires_at = $this->newExpiry();
        $this->code_digest = self::digestOf($this->codeValue());

        $this->save();

        $this->raise(new ProjectLinkCreated($project->id, $project->number));
    }

    /**
     * Keeps which user asked for the code, whose machine the folder is then linked on.
     */
    public function noteAskedBy(Actor $user): void
    {
        $this->linked_by_id = new Some($user->actorId());

        $this->save();
    }

    /**
     * Links the folder the script reported, once the code it came with holds: the user who got the code chose the folder
     * in their terminal. Gives the folder its key and raises the event for it.
     */
    public function updateWith(Project $project, self $pending, LinkProjectFolderData $data): void
    {
        $pending->assertAcceptsCode($data->code);

        if ($pending->id !== $this->id) {
            $pending->delete();
        }

        $this->status = ProjectLinkStatus::Linked;
        $this->folder = $data->folder;
        $this->machine = $data->machine;
        $this->linked_by_id = $pending->linked_by_id;
        $this->remote = $data->remote;

        $this->key_issued_at = now()->startOfSecond();
        $this->key_digest = $this->key()->map(self::digestOf(...));

        $this->clearAgentsKey();

        $this->save();

        $this->raise(new ProjectLinkUpdated($project->id, $project->number));
    }

    /**
     * Ends the link to its folder and its key, so the link script no longer reaches the journal; the folder and its files stay.
     * Raises the event for it.
     */
    public function unlinkFolder(Project $project): void
    {
        foreach (get_class_vars(self::class)['attributes'] as $column => $default) {
            $value = $default === Option::NONE ? new None() : $default;

            $this->setAttribute($column, $value);
        }

        $this->save();

        $this->raise(new ProjectLinkFolderUnlinked($project->id, $project->number));
    }

    /**
     * Keeps the files on the machine of the link, so agents work there through a driver in a terminal and the server needs
     * no access. Raises the event for it.
     */
    public function keepFiles(Project $project): void
    {
        $this->assertLinked();

        $this->keeps_files = true;

        $this->save();

        $this->raise(new ProjectLinkFilesKept($project->id, $project->number));
    }

    /**
     * Lets agents on the server work in the linked folder with a key of their own, new each time. Raises the event for
     * it.
     */
    public function allowAgents(Project $project): void
    {
        $this->assertLinked();

        $this->agents_key_issued_at = now()->startOfSecond();
        $this->agents_key_digest = $this->agentsKey()->map(self::digestOf(...));

        $this->save();

        $this->raise(new ProjectLinkAgentsAllowed($project->id, $project->number));
    }

    /**
     * Ends the work of agents in the linked folder: their key works no more. Raises the event for it.
     */
    public function stopAgents(Project $project): void
    {
        $this->clearAgentsKey();

        $this->save();

        $this->raise(new ProjectLinkAgentsStopped($project->id, $project->number));
    }

    /**
     * Notes that the linked machine has no program to run. Raises the event for it.
     */
    public function noteMissingPrograms(Project $project): void
    {
        $this->assertLinked();

        $this->programs_missing_at = now()->toIso8601String();

        $this->save();

        $this->raise(new ProjectLinkProgramsMissing($project->id, $project->number));
    }

    /**
     * Takes back a link code nobody used, as the project got files of its own elsewhere.
     */
    public function cancelUnused(Project $project): void
    {
        $this->delete();

        $this->raise(new ProjectLinkCancelled($project->id, $project->number));
    }

    /**
     * When the link's code stops working, as text; none once it waits on no code.
     *
     * @return Option<string>
     */
    public function codeExpiry(): Option
    {
        if (! $this->isWaitingOnCode()) {
            return None::create();
        }

        return new Some($this->code_expires_at->toIso8601String());
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether it is linked to a folder.
     */
    public function isLinked(): bool
    {
        return $this->status->is(ProjectLinkStatus::Linked);
    }

    /**
     * Whether it is the link the page showed, the one whose code ends at the time the page showed.
     */
    public function isShownAs(ShownLinkData $shown): bool
    {
        return $shown->codeExpiresAt === $this->codeEnd();
    }

    /**
     * Whether the link is to the folder the storage lies in.
     */
    public function holdsFolderOf(ProjectStorage $storage): bool
    {
        return $this->folder->filter(static fn (string $folder): bool => $folder === $storage->location)->isDefined();
    }

    /**
     * Whether the link only waits on a code that never brought a folder.
     */
    public function isUnused(): bool
    {
        return $this->status->is(ProjectLinkStatus::Waiting) && $this->folder->isEmpty();
    }

    /**
     * Whether the link still waits for its script and its code has not run out.
     */
    public function isWaitingOnCode(): bool
    {
        return $this->status->is(ProjectLinkStatus::Waiting) && $this->pendingCode()->isOpen();
    }

    /**
     * Whether agents on the server may work in the linked folder.
     */
    public function allowsAgents(): bool
    {
        return $this->agents_key_digest->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * Where agents work on the linked folder: on the machine that keeps the files, or on the server.
     */
    public function agentWorkLine(): string
    {
        $keptOn = $this->machine->filter(fn (): bool => $this->keeps_files);

        foreach ($keptOn as $machine) {
            return __('projects.reader.kept_on_machine', ['machine' => $machine]);
        }

        if ($this->allowsAgents()) {
            return __('projects.reader.agents_allowed');
        }

        return __('projects.reader.server_needs_files');
    }

    /**
     * When the link's code ends, in seconds since the epoch.
     */
    public function codeEnd(): int
    {
        return $this->code_expires_at->getTimestamp();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectLinkResource
    {
        return ProjectLinkResource::from($this);
    }

    /**
     * The key a linked folder keeps to reach the journal with, new for each confirmed folder; none before one is confirmed.
     *
     * @return Option<string>
     */
    public function key(): Option
    {
        return $this->key_issued_at->map($this->keyIssuedAt(?, self::KEY_PURPOSE));
    }

    /**
     * The folder as this link confirmed it; none before one is confirmed.
     *
     * @return Option<LinkedFolder>
     */
    public function confirmedFolder(): Option
    {
        $linkKey = hash('sha256', "{$this->id}:{$this->key_digest->getOrElse('')}");

        return $this->folder->map(LinkedFolder::at($this->project_id, $linkKey, ?));
    }

    /**
     * The key with which the machine fetches the work of agents; none while no agent may work in the folder.
     *
     * @return Option<string>
     */
    public function agentsKey(): Option
    {
        return $this->agents_key_issued_at->map($this->keyIssuedAt(?, self::AGENTS_KEY_PURPOSE));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a code that is not the one the link waits on, or that ran out.
     */
    public function assertAcceptsCode(string $code): void
    {
        if ($this->isRefused($code)) {
            throw ProjectRefused::linkCodeRefused();
        }
    }

    /**
     * Refuses a link that is not linked to a folder yet.
     */
    public function assertLinked(): void
    {
        if ($this->status->isNot(ProjectLinkStatus::Linked)) {
            throw ProjectRefused::notLinked();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the code opens nothing: another one, or none is waited for.
     */
    private function isRefused(string $code): bool
    {
        return ! $this->isWaitingOnCode() || ! $this->hasDigestOf($code);
    }

    /**
     * The time the next code runs out, always later than the last one so no two codes or keys of a link are alike.
     */
    private function newExpiry(): Carbon
    {
        $expiry = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();

        if ($this->code_expires_at->greaterThanOrEqualTo($expiry)) {
            return $this->code_expires_at->copy()->addSecond();
        }

        return $expiry;
    }

    /**
     * Takes the key of the agents away.
     */
    private function clearAgentsKey(): void
    {
        $this->agents_key_digest->clear();
        $this->agents_key_issued_at->clear();
    }

    /**
     * The key given out at that time for the purpose.
     */
    private function keyIssuedAt(Carbon|string $issuedAt, string $purpose): string
    {
        $timestamp = Carbon::parse($issuedAt)->getTimestamp();
        $source = "{$this->id}|{$timestamp}|{$purpose}";

        return hash_hmac('sha256', $source, (string) config('app.key'));
    }

    // ----------[ Scopes ]----------

    /**
     * The link whose key has the digest.
     *
     * @param  Builder<static>  $query
     * @param  string  $digest
     */
    #[Scope]
    protected function forKeyDigest(Builder $query, string $digest): void
    {
        $query->where('key_digest', $digest);
    }

    /**
     * The links with a code waiting to be used.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function waitingForMachine(Builder $query): void
    {
        $query->where('status', ProjectLinkStatus::Waiting);
    }
}
