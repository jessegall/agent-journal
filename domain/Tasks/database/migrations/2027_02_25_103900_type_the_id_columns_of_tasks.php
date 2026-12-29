<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'task_logs' => ['actor_id'],
            'task_project_choices' => ['actor_id'],
            'task_waits' => ['subject_id'],
            'tasks' => ['actor_id', 'holder_actor_id'],
        ];
    }
};
