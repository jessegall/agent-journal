<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'record_links' => ['actor_id', 'source_id', 'target_id'],
            'record_shares' => ['actor_id', 'audience_id', 'record_id'],
            'record_transfers' => ['actor_id', 'giver_actor_id', 'receiver_actor_id', 'record_id'],
        ];
    }
};
