<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\LightRecords;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Gives only the names of projects, for a list that shows many records with the project each belongs to.
 *
 * @extends LightRecords<Project, ProjectName>
 */
final readonly class ProjectNames extends LightRecords
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function columns(): array
    {
        return ['id', 'name', 'short_name'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lightRecordOf(Model $model): ProjectName
    {
        return new ProjectName($model->id, $model->name, $model->short_name);
    }
}
