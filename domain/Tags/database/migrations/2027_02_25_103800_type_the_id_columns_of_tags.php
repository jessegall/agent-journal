<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'tagged_records' => ['actor_id'],
            'tags' => ['actor_id'],
        ];
    }
};
