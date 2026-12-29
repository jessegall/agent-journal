<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'questions' => ['actor_id', 'inbox_id', 'shown_inbox_id'],
        ];
    }
};
