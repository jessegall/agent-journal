<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'toolkit_archives' => ['actor_id'],
            'toolkit_entries' => ['actor_id'],
            'toolkit_images' => ['actor_id'],
        ];
    }
};
