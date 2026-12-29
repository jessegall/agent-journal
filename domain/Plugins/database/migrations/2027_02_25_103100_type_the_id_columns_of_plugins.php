<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'plugin_check_runs' => ['actor_id', 'checkout_id', 'project_id'],
            'plugin_proposals' => ['actor_id'],
            'plugins' => ['actor_id'],
            'project_plugins' => ['checkout_id', 'project_id'],
        ];
    }
};
