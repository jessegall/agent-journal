<?php

declare(strict_types=1);

namespace Tests\Fixtures\PolicyDeclarations\Policies;

class NotePolicy
{
    public function view(): bool
    {
        return true;
    }
}
