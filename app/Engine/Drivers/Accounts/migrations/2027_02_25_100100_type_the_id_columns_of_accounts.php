<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'account_logins' => ['actor_id'],
            'accounts' => ['actor_id', 'owner_actor_id'],
        ];
    }
};
