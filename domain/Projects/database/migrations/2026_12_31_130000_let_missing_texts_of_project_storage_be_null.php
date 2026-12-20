<?php

declare(strict_types=1);

use App\Engine\Domains\BlankTextMigration;

return new class extends BlankTextMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'project_checkouts' => ['branch', 'start_commit'],
            'project_storage' => ['note'],
            'storage_operations' => ['outcome'],
        ];
    }
};
