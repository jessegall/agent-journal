<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'document_revisions' => ['actor_id'],
            'documents' => ['actor_id', 'drafter_id'],
        ];
    }
};
