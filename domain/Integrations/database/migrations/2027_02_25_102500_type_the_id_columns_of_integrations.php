<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'described_services' => ['inbox_id'],
            'integration_accounts' => ['actor_id', 'owner_actor_id'],
            'integration_calls' => ['actor_id', 'inbox_id'],
            'integration_changes' => ['actor_id', 'inbox_id'],
            'integration_proposals' => ['actor_id', 'decider_actor_id', 'inbox_id'],
            'integration_versions' => ['approver_actor_id', 'proposer_actor_id'],
            'repository_imports' => ['actor_id'],
            'repository_publications' => ['actor_id'],
        ];
    }
};
