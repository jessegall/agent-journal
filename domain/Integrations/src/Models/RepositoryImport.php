<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Events\RepositoryImportCreated;
use Domain\Integrations\Events\RepositoryImportUpdated;
use Domain\Integrations\Exceptions\RepositoryImportRefused;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * One repository being cloned into a folder of the journal's machine: waiting, cloned or failed, and the project it
 * became once cloned. The second root of the Integrations domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $account_id
 * @property string $repository
 * @property string $folder
 * @property RepositoryImportStatus $status
 * @property Option<string> $project_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read IntegrationAccount $account
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('repository_imports')]
final class RepositoryImport extends RootModel
{
    /**
     * owner/name, where neither part is a folder step such as . or ..
     */
    private const string REPOSITORY_PATTERN = '/^(?!\.{1,2}\/)(?!.*\/\.{1,2}$)[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/';

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => RepositoryImportStatus::class,
            'project_id' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A waiting import of the repository for a connected account, with the next import number.
     */
    public static function create(IntegrationAccount $account, Actor $actor, CreateRepositoryImportData $data): self
    {
        $account->assertConnected();
        self::assertValidRepository($data->repository);

        $import = new self();
        $import->actor_id = $actor->getKey();
        $import->number = NumberAllocator::of(self::class)->next();
        $import->account_id = $account->id;
        $import->repository = $data->repository;
        $import->folder = self::folderOf($data->repository);
        $import->status = RepositoryImportStatus::Waiting;
        $import->save();
        $import->raise(new RepositoryImportCreated($import->id, $import->number, $account->id));

        return $import;
    }

    // ----------[ Mutations ]----------

    /**
     * Marks the import cloned or failed, or gives a cloned import the project it became.
     *
     * @param  Option<string>  $projectId  the project a cloned import became; none to keep the one it has
     */
    public function updateWith(UpdateRepositoryImportData $data, Option $projectId): void
    {
        $this->assertCanChangeTo($data, $projectId);

        $this->status = $data->status;

        if ($projectId->isDefined()) {
            $this->project_id = $projectId;
        }

        $this->save();
        $this->raise($this->updatedEvent());
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the import still waits to be cloned.
     */
    public function isWaiting(): bool
    {
        return $this->status === RepositoryImportStatus::Waiting;
    }

    /**
     * Whether the repository was cloned and has not become a project yet.
     */
    public function awaitsProject(): bool
    {
        return $this->status === RepositoryImportStatus::Cloned && $this->project_id->isEmpty();
    }

    // ----------[ Getters ]----------

    /**
     * The project a cloned repository becomes: named after the repository, in the folder it was cloned to.
     */
    public function projectData(): CreateProjectData
    {
        $name = basename($this->repository);

        return CreateProjectData::from(['name' => $name, 'folder' => $this->folder]);
    }

    #[Override]
    public function asResource(): RepositoryImportResource
    {
        return RepositoryImportResource::from($this);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a repository that is not written owner/name.
     */
    private static function assertValidRepository(string $repository): void
    {
        if (self::isNotARepository($repository)) {
            throw RepositoryImportRefused::invalidRepository($repository);
        }
    }

    /**
     * Refuses a move other than from waiting to cloned or failed, or from cloned without a project to cloned with it.
     *
     * @param  Option<string>  $projectId
     * @return void
     */
    private function assertCanChangeTo(UpdateRepositoryImportData $data, Option $projectId): void
    {
        $isFromWaiting = $this->isWaiting() && $data->status !== RepositoryImportStatus::Waiting;

        $isGivenProject = $this->status === RepositoryImportStatus::Cloned
            && $data->status === RepositoryImportStatus::Cloned
            && $this->project_id->isEmpty()
            && $projectId->isDefined();

        if ($this->isMoveNotAllowed($isFromWaiting, $isGivenProject)) {
            throw RepositoryImportRefused::notAllowed($this->number, $data->status->value);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The folder the repository is cloned into: one folder for each owner and name under the projects root.
     */
    private static function folderOf(string $repository): string
    {
        $root = rtrim((string) config('journal.integrations.projects_root'), '/');

        return "{$root}/{$repository}";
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
            $this->folder,
            $this->project_id,
        );
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the imports by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Whether the text is no repository address.
     */
    private static function isNotARepository(string $repository): bool
    {
        return preg_match(self::REPOSITORY_PATTERN, $repository) !== 1;
    }

    /**
     * Whether the import moves neither from waiting nor to a given project.
     */
    private function isMoveNotAllowed(bool $isFromWaiting, bool $isGivenProject): bool
    {
        return ! $isFromWaiting && ! $isGivenProject;
    }
}
