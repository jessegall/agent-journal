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
use App\Engine\Options\Some;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\ImportCommitData;
use Domain\Integrations\Data\RenewRepositoryImportData;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Enums\ImportCheck;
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
 * @property ClearableOption<string> $branch
 * @property ClearableOption<string> $commit
 * @property int $attempt
 * @property ClearableOption<string> $token_digest
 * @property ClearableOption<string> $fill_operation_id
 * @property list<string> $work_subjects
 * @property ImportCheck $check_status
 * @property ClearableOption<CheckRefusal> $refusal
 * @property int $check_attempts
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
 * @method static \App\Engine\Domains\ModelQuery<static> requestedAs(string $accountId, \Domain\Integrations\Data\CreateRepositoryImportData $data)
 * @method static \App\Engine\Domains\ModelQuery<static> uncheckedSince(\Illuminate\Support\Carbon $moment)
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
        'check_attempts' => 0,
        'check_status' => ImportCheck::Passed,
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
            'project_id' => ClearableOption::class,
            'branch' => ClearableOption::class,
            'check_status' => ImportCheck::class,
            'refusal' => ClearableOption::asCast(CheckRefusal::class),
            'commit' => ClearableOption::class,
            'token_digest' => ClearableOption::class,
            'fill_operation_id' => ClearableOption::class,
            'work_subjects' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The import of the repository as it was asked for, which has no project before its check passes.
     */
    public static function requested(IntegrationAccount $account, Actor $actor, CreateRepositoryImportData $data): self
    {
        return self::madeBy($account, $actor)->asking($data)->start($account);
    }

    /**
     * The import of the same project and branch for new work, without a commit until the clone reads the newest.
     */
    public function renewFor(
        IntegrationAccount $account,
        Actor $actor,
        RenewRepositoryImportData $data,
    ): self {
        $import = self::madeBy($account, $actor);

        $import->repository = $this->repository;
        $import->branch = $this->branch->get();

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
     * Sets the repository, branch and commit that were asked for, which wait for their check.
     */
    private function asking(CreateRepositoryImportData $data): self
    {
        $this->repository = $data->repository;
        $this->check_status = ImportCheck::Checking;

        foreach ($data->branch as $branch) {
            $this->branch = $branch;
        }

        foreach ($data->commit as $commit) {
            $this->commit = $commit;
        }

        return $this;
    }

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

    /**
     * Gives the checked import its project, with the branch and commit that were read.
     */
    public function pass(RepositoryPreviewData $preview, ImportOperation $fill): void
    {
        $this->branch = $preview->branch;

        foreach ($preview->commit as $commit) {
            $this->commit = $commit;
        }

        $this->endCheck($fill->projectId, $fill->id);
    }

    /**
     * Gives the checked import the project an earlier one made of the same branch and commit.
     */
    public function passAs(self $earlier): void
    {
        $this->branch = $earlier->branch->get();

        foreach ($earlier->commit as $commit) {
            $this->commit = $commit;
        }

        $this->endCheck($earlier->project_id->get(), $earlier->fill_operation_id->get());
    }

    /**
     * Keeps why the import gets no project.
     */
    public function refuseCheck(CheckRefusal $reason): void
    {
        $this->check_status = ImportCheck::Refused;
        $this->refusal = new Some($reason);

        $this->save();

        $this->raise($this->updatedEvent());
    }

    /**
     * Counts one more try of a check whose worker did not end it.
     */
    public function countCheckAttempt(): void
    {
        $this->check_attempts++;

        $this->save();
    }

    /**
     * Keeps the commit the clone takes, which was read when it began.
     */
    public function cloneFrom(ImportCommitData $data): void
    {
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
     * Passes the check with the project and the work that fills it.
     */
    private function endCheck(string $projectId, string $fillId): void
    {
        $this->project_id = $projectId;
        $this->fill_operation_id = $fillId;
        $this->check_status = ImportCheck::Passed;

        $this->save();

        $this->raise($this->updatedEvent());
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
            ->where('check_status', ImportCheck::Passed)
            ->where('repository', $preview->repository)
            ->where('branch', $preview->branch)
            ->where('commit', $preview->commit->getOrElse(null));
    }

    /**
     * Keeps the imports of the account that were asked for with the same repository, branch and commit.
     *
     * @param  Builder<self>  $query
     * @param  string  $accountId
     * @param  CreateRepositoryImportData  $data
     * @return void
     */
    #[Scope]
    protected function requestedAs(Builder $query, string $accountId, CreateRepositoryImportData $data): void
    {
        $query->where('account_id', $accountId)
            ->where('repository', $data->repository)
            ->where('branch', $data->branch->getOrElse(null))
            ->where('commit', $data->commit->getOrElse(null));
    }

    /**
     * Keeps the imports still being checked that nothing changed since the moment.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $moment
     * @return void
     */
    #[Scope]
    protected function uncheckedSince(Builder $query, Carbon $moment): void
    {
        $query->where('check_status', ImportCheck::Checking)->where('updated_at', '<', $moment);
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
