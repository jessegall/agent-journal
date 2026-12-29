<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'comment_receipts' => ['actor_id'],
            'comments' => ['actor_id'],
        ];
    }
};
