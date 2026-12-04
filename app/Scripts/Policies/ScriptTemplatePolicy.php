<?php

declare(strict_types=1);

namespace App\Scripts\Policies;

use App\Access\Contracts\OwnerPolicy;
use App\Scripts\Models\ScriptTemplate;

final readonly class ScriptTemplatePolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return ScriptTemplate::class;
    }
}
