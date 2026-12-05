<?php

declare(strict_types=1);

namespace Tests\Fixtures\PolicyAccess;

use App\Access\Contracts\OwnerPolicy;
use Tests\Fixtures\Modules\Notes\Models\Note;

final readonly class ArchivePolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return Note::class;
    }
}

