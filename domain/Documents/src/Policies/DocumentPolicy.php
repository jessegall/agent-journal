<?php

declare(strict_types=1);

namespace Domain\Documents\Policies;

use App\Access\Contracts\WorkspacePolicy;
use App\Actors\Contracts\Actor;
use Domain\Documents\Models\Document;

/**
 * Who may act on Document records: the grant decides.
 */
final readonly class DocumentPolicy implements WorkspacePolicy
{
    public static function model(): string
    {
        return Document::class;
    }
}
