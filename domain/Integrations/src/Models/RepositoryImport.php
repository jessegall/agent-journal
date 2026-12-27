<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportCreated;
use Domain\Integrations\Events\RepositoryImportUpdated;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Models\Concerns\Api\RepositoryImportRelationApi;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Projects\Contracts\ImportOperation;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One repository being cloned into a folder of the journal's machine: waiting, cloned or failed, and the project it
 * became once cloned. The second root of the Integrations domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $account_id
 * @property string $repository
 * @property RepositoryImportStatus $status
 * @property ClearableOption<string> $project_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $branch
 * @property string $commit
 * @property int $attempt
 * @property ClearableOption<string> $token_digest
 * @property ClearableOption<string> $note
 * @property ClearableOption<string> $fill_operation_id
 * @property list<string> $work_subjects
 * @property-read IntegrationAccount $account
 * @property-read Project|null $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> cloningWithToken(string $tokenDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> confirmedAs(string $accountId, \Domain\Integrations\Data\RepositoryPreviewData $preview)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[SequenceNumber('number')]
#[Table('repository_imports')]
final class RepositoryImport extends RootModel
{
    use BelongsToOneActor;
    use MatchesNumber;
    use RepositoryImportRelationApi;

    /**
     * How many characters of a commit are shown.
     */
    private const int SHORT_COMMIT_LENGTH = 7;

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'attempt' => 0,
        'note' => Option::NONE,
        'status' => RepositoryImportStatus::Waiting,
    ];

    /**
     * What the import works for is internal to the domain.
     *
     * @var list<string>
     */
    protected $hidden = ['work_subjects'];

    /**
     * @column work_subjects list<string>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => RepositoryImportStatus::class,
            'project_id' => ClearableOption::class,
            'token_digest' => ClearableOption::class,
            'fill_operation_id' => ClearableOption::class,
            'work_subjects' => 'array',
            'note' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A waiting import of the repository for a connected account, with the next import number.
     */
    public static function create(
        IntegrationAccount $account,
        Actor $actor,
        ImportOperation $fill,
        RepositoryPreviewData $preview,
    ): self {
        $account->assertConnected();

        $import = new self();

        $import->setActor($actor);

        $import->setAccount($account);

        $import->fillFromData($preview);

        $import->project_id = $fill->projectId;

        $import->fill_operation_id = $fill->id;

        $import->save();

        $import->raise(new RepositoryImportCreated($import->id, $import->number, $account->id));

        return $import;
    }

    /**
     * A new waiting import of the repository a failed import could not clone, with the account the project uses now;
     * refused unless the import failed and is still the newest import of its project.
     *
     * @param  RepositoryImport  $failed
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @param  ImportOperation  $fill
     * @param  RepositoryPreviewData  $preview
     * @return self
     */
    public static function createRetryOf(
        RepositoryImport $failed,
        IntegrationAccount $account,
        Actor $actor,
        ImportOperation $fill,
        RepositoryPreviewData $preview,
    ): self {
        $newest = self::query()->forProject($failed->project_id->get())->newestNumberFirst()->firstOrFail();

        $failed->assertRetryable($newest);

        return self::create($account, $actor, $fill, $preview);
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps what the turn counted for that started it, so the import goes on only while its chats allow the account;
     * nothing for a user, who works in no turn.
     *
     * @param  list<string>  $subjects
     */
    public function keepWork(array $subjects): void
    {
        if ($subjects === []) {
            return;
        }

        $this->work_subjects = $subjects;

        $this->save();
    }

    /**
     * Marks the import cloned or failed; its attempt's token stops working.
     */
    public function updateWith(UpdateRepositoryImportData $data): void
    {
        $this->assertCanChangeTo($data);

        $this->fillFromData($data);

        $this->token_digest->clear();

        $this->save();

        $this->raise($this->updatedEvent());
    }

    /**
     * Counts the next clone attempt and keeps the digest of the token its login uses.
     */
    public function startAttempt(StartCloneAttemptData $data): void
    {
        $this->assertWaiting();

        $this->attempt++;

        $this->fillFromData($data);

        $this->save();

        $this->raise($this->updatedEvent());
    }

    // ----------[ Relations ]----------

    /**
     * The account the import clones with.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    /**
     * The project of the repository import.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a clone of the repository was started: its folder was ready.
     */
    public function hasStartedCloning(): bool
    {
        return $this->attempt > 0;
    }

    /**
     * Whether the import still waits to be cloned.
     */
    public function isWaiting(): bool
    {
        return $this->status->is(RepositoryImportStatus::Waiting);
    }

    /**
     * Whether the import failed, so its repository may be cloned again.
     */
    public function hasFailed(): bool
    {
        return $this->status->is(RepositoryImportStatus::Failed);
    }

    // ----------[ Getters ]----------

    /**
     * The first characters of the commit, as Git shows it.
     */
    public function shortCommit(): string
    {
        return substr($this->commit, 0, self::SHORT_COMMIT_LENGTH);
    }

    /**
     * The name of the container of the import's current attempt, so a retry finds it.
     */
    public function containerName(): string
    {
        return "journal-clone-{$this->id}-{$this->attempt}";
    }

    /**
     * The name of the container of the import's last attempt; none before its first.
     *
     * @return Option<string>
     */
    public function lastContainerName(): Option
    {
        return Option::when($this->attempt > 0, $this->containerName());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RepositoryImportResource
    {
        return RepositoryImportResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a move other than from waiting to cloned or failed.
     */
    private function assertCanChangeTo(UpdateRepositoryImportData $data): void
    {
        if (! $this->isFromWaiting($data)) {
            throw RepositoryImportRefused::notAllowed($this->number, $data->status->value);
        }
    }

    /**
     * Refuses to clone again an import that did not fail, or whose project was imported again since.
     */
    private function assertRetryable(RepositoryImport $newest): void
    {
        if (! $this->isCurrentFailure($newest)) {
            throw RepositoryImportRefused::notAllowed($this->number, RepositoryImportStatus::Waiting->value);
        }
    }

    /**
     * Refuses a new attempt for an import that ended.
     */
    private function assertWaiting(): void
    {
        if (! $this->isWaiting()) {
            throw RepositoryImportRefused::notAllowed($this->number, $this->status->value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the change takes the import out of its wait.
     */
    private function isFromWaiting(UpdateRepositoryImportData $data): bool
    {
        return $this->isWaiting() && $data->status->isNot(RepositoryImportStatus::Waiting);
    }

    /**
     * Whether it failed and no newer import came after it.
     */
    private function isCurrentFailure(RepositoryImport $newest): bool
    {
        return $this->hasFailed() && $newest->is($this);
    }

    /**
     * The event of a change, carrying what a project made from the clone is made with.
     */
    private function updatedEvent(): RepositoryImportUpdated
    {
        return new RepositoryImportUpdated(
            $this->id,
            $this->number,
            $this->actor_id,
            $this->status,
            $this->repository,
            $this->project_id,
        );
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the import of the account that was confirmed for that branch and commit of the repository and did not fail.
     *
     * @param  Builder<self>  $query
     * @param  string  $accountId
     * @param  RepositoryPreviewData  $preview
     * @return void
     */
    #[Scope]
    protected function confirmedAs(Builder $query, string $accountId, RepositoryPreviewData $preview): void
    {
        $query->where('account_id', $accountId)
            ->where('repository', $preview->repository)
            ->where('branch', $preview->branch)
            ->where('commit', $preview->commit)
            ->where('status', '<>', RepositoryImportStatus::Failed);
    }

    /**
     * Keeps the import that still clones with the token of that digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $tokenDigest
     * @return void
     */
    #[Scope]
    protected function cloningWithToken(Builder $query, string $tokenDigest): void
    {
        $query->waiting()->where('token_digest', $tokenDigest);
    }

    /**
     * Keeps the imports that still wait to be cloned.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', RepositoryImportStatus::Waiting);
    }

    /**
     * Keeps the imports into the project, of every try.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     * @return void
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }
}
