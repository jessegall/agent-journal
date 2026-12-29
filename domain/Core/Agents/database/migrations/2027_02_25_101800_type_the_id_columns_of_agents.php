<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'agent_starts' => ['actor_id'],
            'agents' => ['account_id', 'owner_actor_id'],
            'turn_deliveries' => ['actor_id'],
            'work_messages' => ['agent_id', 'message_id'],
        ];
    }
};
