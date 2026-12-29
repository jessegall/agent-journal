<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'automation_drafts' => ['actor_id', 'agent_actor_id', 'editor_actor_id'],
            'automations' => ['actor_id', 'approver_actor_id', 'editor_actor_id', 'said_actor_id'],
        ];
    }
};
