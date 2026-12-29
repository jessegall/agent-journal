<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'awaited_readers' => ['actor_id'],
            'inbox_members' => ['actor_id'],
            'inboxes' => ['owner_actor_id'],
            'message_reactions' => ['actor_id'],
            'uploads' => ['actor_id'],
        ];
    }
};
