<?php

declare(strict_types=1);

use App\Engine\Domains\BlankTextMigration;

return new class extends BlankTextMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'documents' => ['abstract', 'body'],
            'document_revisions' => ['abstract', 'body'],
        ];
    }
};
