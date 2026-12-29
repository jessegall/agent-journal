<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'script_revisions' => ['actor_id'],
            'script_store_values' => ['actor_id', 'script_id'],
            'script_test_runs' => ['actor_id'],
            'scripts' => ['actor_id', 'binding_id'],
        ];
    }
};
