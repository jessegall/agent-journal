<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Projects\Enums\FolderMode;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectCheckoutConfirmed;
use Domain\Projects\Events\ProjectCheckoutEnded;
use Domain\Projects\Events\ProjectCheckoutFailed;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * What one actor works in for a project: the project's own folder or a separate copy, the commit it started from and its
 * branch, once the work that prepares it confirms it.
 *
 * @property string $id
 * @property string $project_id
 * @property string $actor_id
 * @property string $storage_id
 * @property string $source_id
 * @property FolderMode $mode
 * @property ProjectCheckoutStatus $status
 * @property string $operation_id
 * @property string $generation
 * @property string $start_commit
 * @property string $branch
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_checkouts')]
final class ProjectCheckout extends ChildModel
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'mode' => FolderMode::class,
            'status' => ProjectCheckoutStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, being prepared by the operation, in the storage made from the source.
     */
    public static function create(Project $project, string $actorId, ProjectStorage $storage, ProjectStorage $source, FolderMode $mode, StorageOperation $operation): self
    {
        $checkout = new self();

        $checkout->project_id = $project->id;
        $checkout->actor_id = $actorId;
        $checkout->storage_id = $storage->id;
        $checkout->source_id = $source->id;
        $checkout->mode = $mode;
        $checkout->status = ProjectCheckoutStatus::Preparing;
        $checkout->operation_id = $operation->id;
        $checkout->generation = $storage->generation;
        $checkout->start_commit = '';
        $checkout->branch = '';

        $checkout->save();

        return $checkout;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the result of the work that prepared the checkout; the same result again changes nothing, and a result about
     * another operation or an older generation is refused.
     */
    public function confirm(Project $project, string $operationId, string $generationId, ConfirmProjectCheckoutData $data): void
    {
        $this->assertResultOf($operationId, $generationId);

        if ($this->status === ProjectCheckoutStatus::Ready) {
            return;
        }

        $this->start_commit = $data->commit;
        $this->branch = $data->branch;
        $this->status = ProjectCheckoutStatus::Ready;

        $this->save();

        $this->raise(new ProjectCheckoutConfirmed($project->id, $project->number, $this->id));
    }

    /**
     * Ends the checkout when its actor gets another one; its storage stays.
     */
    public function end(Project $project): void
    {
        $this->status = ProjectCheckoutStatus::Ended;

        $this->save();

        $this->raise(new ProjectCheckoutEnded($project->id, $project->number, $this->id));
    }

    /**
     * Marks the checkout failed when the work that prepared it failed.
     */
    public function fail(Project $project): void
    {
        $this->status = ProjectCheckoutStatus::Failed;

        $this->save();

        $this->raise(new ProjectCheckoutFailed($project->id, $project->number, $this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the checkout has not ended.
     */
    public function isActive(): bool
    {
        return $this->status !== ProjectCheckoutStatus::Ended;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectCheckoutResource
    {
        return ProjectCheckoutResource::from($this);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a result about another operation, or about a generation of the storage the checkout no longer waits for.
     */
    private function assertResultOf(string $operationId, string $generationId): void
    {
        $isAnotherResult = $this->operation_id !== $operationId || $this->generation !== $generationId;

        if ($isAnotherResult) {
            throw ProjectRefused::olderCheckoutResult();
        }
    }
}
