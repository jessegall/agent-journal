<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'extension_versions' => ['approved_by_actor_id'],
            'extensions' => ['added_by_actor_id'],
        ];
    }
};
