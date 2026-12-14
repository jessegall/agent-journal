<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Dtos\ListedFolder;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Events\ProjectTransferCreated;
use Domain\Projects\Events\ProjectTransferUpdated;
use Domain\Projects\Resources\ProjectTransferResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * Files moving between the project's linked machine and the journal: which way, the machine's file list and its
 * digest, the digest of the journal's list, the commit both started from, whether the history goes along and the
 * preview of what differs.
 *
 * @property string $id
 * @property string $project_id
 * @property TransferDirection $direction
 * @property ProjectTransferStatus $status
 * @property string $machine_list
 * @property string $machine_list_digest
 * @property Option<string> $server_list_digest
 * @property Option<string> $base
 * @property bool $includes_history
 * @property Option<TransferPreviewData> $preview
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
#[Table('project_transfers')]
final class ProjectTransfer extends ChildModel
{
    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'previewing',
        'includes_history' => false,
    ];

    /**
     * @column preview \PhpOption\Option<\Domain\Projects\Data\TransferPreviewData>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'direction' => TransferDirection::class,
            'status' => ProjectTransferStatus::class,
            'server_list_digest' => OptionCast::class,
            'base' => OptionCast::class,
            'includes_history' => 'boolean',
            'preview' => OptionCast::class.':'.TransferPreviewData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, from the file list the machine sent.
     */
    public static function create(Project $project, CreateProjectTransferData $data): self
    {
        $transfer = new self();

        $transfer->fillFromData($data);

        $transfer->project_id = $project->id;
        $transfer->machine_list_digest = ListedFolder::fromPrinted($data->machineList)->digest;

        $transfer->save();

        $transfer->raise(new ProjectTransferCreated($project->id, $project->number, $transfer->id));

        return $transfer;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes how far the transfer is and what its preview found.
     */
    public function updateWith(Project $project, UpdateProjectTransferData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        $this->raise(new ProjectTransferUpdated($project->id, $project->number, $this->id));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectTransferResource
    {
        return ProjectTransferResource::from($this);
    }

    /**
     * The files the machine listed.
     */
    public function machineFiles(): ListedFolder
    {
        return ListedFolder::fromPrinted($this->machine_list);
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
}
