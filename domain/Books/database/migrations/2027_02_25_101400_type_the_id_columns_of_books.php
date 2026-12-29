<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'book_chapters' => ['deleter_id'],
            'book_page_readings' => ['actor_id'],
            'book_page_revisions' => ['actor_id'],
            'book_pages' => ['deleter_id'],
            'books' => ['actor_id'],
        ];
    }
};
