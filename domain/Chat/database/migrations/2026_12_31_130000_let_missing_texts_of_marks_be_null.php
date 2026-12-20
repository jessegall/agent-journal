<?php

declare(strict_types=1);

use App\Engine\Domains\BlankTextMigration;

return new class extends BlankTextMigration
{
    #[Override]
    protected function columns(): array
    {
        return ['chat_marks' => ['preview']];
    }
};
