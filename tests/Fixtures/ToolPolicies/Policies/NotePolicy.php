<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Policies;

final class NotePolicy
{
    public function update(): bool
    {
        return true;
    }
}
