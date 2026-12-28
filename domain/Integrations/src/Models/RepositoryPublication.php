<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Data\StartPushAttemptData;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Integrations\Events\RepositoryPublicationCreated;
use Domain\Integrations\Events\RepositoryPublicationUpdated;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Domain\Integrations\Models\Concerns\Api\RepositoryPublicationRelationApi;
use Domain\Integrations\Resources\RepositoryPublicationResource;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One project being published to a new repository of a connected account: the repository is made, the project's
 * files are pushed to it, and then the project's remote is that repository.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $account_id
 * @property string $project_id
 * @property string $name
 * @property RepositoryVisibility $visibility
 * @property RepositoryPublicationStatus $status
 * @property ClearableOption<string> $repository
 * @property ClearableOption<string> $note
 * @property int $attempt
 * @property ClearableOption<string> $token_digest
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $group
 * @property-read IntegrationAccount $account
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> pushingWithToken(string $tokenDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> runningFor(string $projectId)
 *
 * @mixin \Eloquent
 */
#[Table('repository_publications')]
final class RepositoryPublication extends RootModel
{
    use BelongsToOneActor;
    use RepositoryPublicationRelationApi;

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'attempt' => 0,
        'note' => Option::NONE,
        'status' => RepositoryPublicationStatus::Creating,
    ];

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => RepositoryPublicationStatus::class,
            'visibility' => RepositoryVisibility::class,
            'group' => ClearableOption::class,
            'repository' => ClearableOption::class,
            'token_digest' => ClearableOption::class,
            'note' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A publication of the project to a new repository of the account; refused for an account of somebody else or
     * without Git access, a project that has a repository already and one that is being published now.
     */
    public static function create(
        IntegrationAccount $account,
        Actor $actor,
        ProjectContract $project,
        CreateRepositoryPublicationData $data,
    ): self {
        $account->assertUsedBy($actor);
        $account->assertPublishes();

        self::assertPublishable($project);

        $publication = new self();

        $publication->setActor($actor);
        $publication->setAccount($account);
        $publication->setProject($project);

        $publication->fillFromData($data);

        $publication->save();

        $publication->raise(new RepositoryPublicationCreated($publication->id, $publication->project_id));

        return $publication;
    }

    // ----------[ Mutations ]----------

    /**
     * Writes how far the publication came; refused once it ended.
     */
    public function updateWith(UpdateRepositoryPublicationData $data): void
    {
        $this->assertRunning();

        $this->fillFromData($data, $this->repositoryOf(...));

        $this->token_digest->clear();

        $this->save();

        $this->raise($this->updatedEvent());
    }

    /**
     * Starts one more push, whose container requests its login with the token of the digest.
     */
    public function startAttempt(StartPushAttemptData $data): void
    {
        $this->assertRunning();

        $this->attempt++;

        $this->fillFromData($data);

        $this->save();

        $this->raise($this->updatedEvent());
    }

    // ----------[ Relations ]----------

    /**
     * The account the repository is published with.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    /**
     * The project of the repository publication.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the publication still goes on.
     */
    public function isRunning(): bool
    {
        return $this->status->isOneOf(RepositoryPublicationStatus::Creating, RepositoryPublicationStatus::Pushing);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RepositoryPublicationResource
    {
        return RepositoryPublicationResource::from($this);
    }

    /**
     * The name of the container of the current push.
     */
    public function containerName(): string
    {
        return "journal-push-{$this->id}-{$this->attempt}";
    }

    /**
     * The name of the container of the publication's last attempt; none before its first.
     *
     * @return Option<string>
     */
    public function lastContainerName(): Option
    {
        return Option::when($this->attempt > 0, $this->containerName());
    }

    /**
     * The address of the repository once it is made; none before.
     *
     * @return Option<string>
     */
    public function remoteAddress(): Option
    {
        return $this->repository->map(
            fn (string $repository): string => "https://{$this->account->repositoryHost()}/{$repository}.git",
        );
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a project that has a repository already, and one another publication still goes on for.
     */
    private static function assertPublishable(ProjectContract $project): void
    {
        if (! $project->isPublishable()) {
            throw RepositoryPublicationRefused::notPublishable();
        }

        if (self::query()->runningFor($project->id)->exists()) {
            throw RepositoryPublicationRefused::running();
        }
    }

    /**
     * Refuses a change once the publication ended.
     */
    private function assertRunning(): void
    {
        if (! $this->isRunning()) {
            throw RepositoryPublicationRefused::ended();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The repository as the column keeps it.
     *
     * @param  mixed  $value
     * @param  string  $property
     * @return Option<string>
     */
    private function repositoryOf(mixed $value, string $property): mixed
    {
        if ($property === 'repository') {
            return new Some($value);
        }

        return $value;
    }

    /**
     * The event that says how far the publication came.
     */
    private function updatedEvent(): RepositoryPublicationUpdated
    {
        return new RepositoryPublicationUpdated($this->id, $this->project_id, $this->status);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the publication whose push requests its login with the token of the digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $tokenDigest
     */
    #[Scope]
    protected function pushingWithToken(Builder $query, string $tokenDigest): void
    {
        $query->where('token_digest', $tokenDigest)->where('status', RepositoryPublicationStatus::Pushing);
    }

    /**
     * Keeps the publications of the project that still go on.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function runningFor(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId)
            ->whereIn('status', [RepositoryPublicationStatus::Creating, RepositoryPublicationStatus::Pushing]);
    }
}
