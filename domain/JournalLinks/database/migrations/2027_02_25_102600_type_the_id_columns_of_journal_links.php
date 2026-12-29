<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'link_changes' => ['actor_id', 'message_id'],
            'linked_messages' => ['message_id'],
        ];
    }
};
