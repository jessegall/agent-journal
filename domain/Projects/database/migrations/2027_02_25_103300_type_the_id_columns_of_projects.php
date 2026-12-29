<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'project_checkouts' => ['settings_id'],
            'projects' => ['actor_id', 'joined_project_id'],
            'storage_operations' => ['starter_actor_id'],
        ];
    }
};
