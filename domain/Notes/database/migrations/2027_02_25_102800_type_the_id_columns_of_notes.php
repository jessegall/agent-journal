<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'notes' => ['actor_id', 'changed_by_actor_id'],
        ];
    }
};
