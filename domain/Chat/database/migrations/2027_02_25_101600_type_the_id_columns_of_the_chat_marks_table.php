<?php

declare(strict_types=1);

use App\Engine\Domains\IdColumnMigration;

return new class extends IdColumnMigration
{
    #[Override]
    protected function columns(): array
    {
        return [
            'chat_marks' => [
                'actor_id',
                'boxed_inbox_id',
                'process_id',
                'reply_message_id',
                'run_id',
                'work_message_id',
            ],
        ];
    }
};
