<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'user_instruction_revisions' => ['actor_id'],
            'user_instructions' => ['drafter_id'],
        ];
    }
};
