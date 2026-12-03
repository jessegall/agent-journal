<?php

declare(strict_types=1);

namespace Tests\Fixtures\Policies\Moved;

use App\Access\Contracts\Policy;
use Tests\Fixtures\Modules\Notes\Models\Note;

/**
 * A policy that shares its name with the Notes module's own, which the catalogue must refuse, as grants are kept by name.
 */
final readonly class NotePolicy implements Policy
{
    public static function model(): string
    {
        return Note::class;
    }
}
