<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'terminal_chats' => ['parent_actor_id'],
            'waiting_agents' => ['parent_actor_id'],
        ];
    }
};
