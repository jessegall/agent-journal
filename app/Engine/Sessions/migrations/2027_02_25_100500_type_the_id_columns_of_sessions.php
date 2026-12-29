<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'agent_sessions' => ['actor_id'],
            'work_scopes' => ['actor_id'],
        ];
    }
};
