<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Policies;

final class SheetPolicy
{
    public function update(): bool
    {
        return true;
    }
}
