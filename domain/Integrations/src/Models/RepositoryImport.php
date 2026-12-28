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
use Domain\Integrations\Data\RenewRepositoryImportData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Events\RepositoryImportCreated;
use Domain\Integrations\Events\RepositoryImportUpdated;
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
 * One repository being cloned into a folder of the journal's machine, and the project it became once cloned. How far
 * the clone came stands with that project. The second root of the Integrations domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $account_id
 * @property string $repository
 * @property ClearableOption<string> $project_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $branch
 * @property ClearableOption<string> $commit
 * @property int $attempt
 * @property ClearableOption<string> $token_digest
 * @property ClearableOption<string> $fill_operation_id
 * @property list<string> $work_subjects
 * @property-read IntegrationAccount $account
 * @property-read Project|null $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> cloningWithToken(string $tokenDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> confirmedAs(string $accountId, \Domain\Integrations\Data\RepositoryPreviewData $preview)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forFill(string $fillId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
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
    protected $attributes = ['attempt' => 0];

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
            'project_id' => ClearableOption::class,
            'commit' => ClearableOption::class,
            'token_digest' => ClearableOption::class,
            'fill_operation_id' => ClearableOption::class,
            'work_subjects' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The import of the repository that fills the project of the work.
     */
    public static function create(
        IntegrationAccount $account,
        Actor $actor,
        ImportOperation $fill,
        RepositoryPreviewData $preview,
    ): self {
        $import = self::madeBy($account, $actor);

        $import->fillFromData($preview);

        $import->project_id = $fill->projectId;
        $import->fill_operation_id = $fill->id;

        return $import->start($account);
    }

    /**
     * The import of the same project for new work that fills it, with the account the project uses now.
     */
    public function renewFor(
        IntegrationAccount $account,
        Actor $actor,
        RepositoryPreviewData $preview,
        RenewRepositoryImportData $data,
    ): self {
        $import = self::madeBy($account, $actor);

        $import->fillFromData($preview);

        $import->project_id = $this->project_id->get();
        $import->fill_operation_id = $data->fillId;

        return $import->start($account);
    }

    /**
     * An import by the actor with the connected account, which is not saved yet.
     */
    private static function madeBy(IntegrationAccount $account, Actor $actor): self
    {
        $account->assertConnected();

        $import = new self();

        $import->setActor($actor);
        $import->setAccount($account);

        return $import;
    }

    /**
     * Saves the new import, which gets the next number, and raises its event.
     */
    private function start(IntegrationAccount $account): self
    {
        $this->save();

        $this->raise(new RepositoryImportCreated($this->id, $this->number, $account->id));

        return $this;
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
     * Ends the login of the attempt, whose container ended.
     */
    public function endAttempt(): void
    {
        $this->token_digest->clear();

        $this->save();

        $this->raise($this->updatedEvent());
    }

    /**
     * Counts the next clone attempt and keeps the digest of the token its login uses.
     */
    public function startAttempt(StartCloneAttemptData $data): void
    {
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

    // ----------[ Getters ]----------

    /**
     * The first characters of the commit, as Git shows it; none for a repository that was empty.
     *
     * @return Option<string>
     */
    public function shortCommit(): Option
    {
        return $this->commit->map(substr(?, 0, self::SHORT_COMMIT_LENGTH));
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

    // ----------[ Internals ]----------

    /**
     * The event of a change, carrying what a project made from the clone is made with.
     */
    private function updatedEvent(): RepositoryImportUpdated
    {
        return new RepositoryImportUpdated(
            $this->id,
            $this->number,
            $this->actor_id,
            $this->repository,
            $this->project_id,
        );
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the imports of the account that were confirmed for that branch and commit of the repository.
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
            ->where('commit', $preview->commit->getOrElse(null));
    }

    /**
     * Keeps the import whose attempt logs in with the token of that digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $tokenDigest
     * @return void
     */
    #[Scope]
    protected function cloningWithToken(Builder $query, string $tokenDigest): void
    {
        $query->where('token_digest', $tokenDigest);
    }

    /**
     * Keeps the import whose project that work fills.
     *
     * @param  Builder<self>  $query
     * @param  string  $fillId
     * @return void
     */
    #[Scope]
    protected function forFill(Builder $query, string $fillId): void
    {
        $query->where('fill_operation_id', $fillId);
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
