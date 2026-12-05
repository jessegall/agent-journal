<?php

declare(strict_types=1);

namespace Tests\Fixtures\PolicyAccess;

use App\Access\Contracts\Policy;
use Tests\Fixtures\Modules\Notes\Models\Note;

final readonly class NotebookPolicy implements Policy
{
    public static function model(): string
    {
        return Note::class;
    }
}

