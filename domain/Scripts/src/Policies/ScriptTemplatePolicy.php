<?php

declare(strict_types=1);

namespace Domain\Scripts\Policies;

use App\Access\Contracts\OwnerPolicy;
use Domain\Scripts\Models\ScriptTemplate;

final readonly class ScriptTemplatePolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return ScriptTemplate::class;
    }
}
