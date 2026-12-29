<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'artifact_files' => ['actor_id', 'upload_id'],
            'artifact_versions' => ['actor_id'],
            'artifacts' => ['actor_id', 'user_id'],
        ];
    }
};
