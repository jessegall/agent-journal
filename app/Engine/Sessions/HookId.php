<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Support\Str;

/**
 * The id of a hook, which also says in which order the hooks of a run came. The program in Rust writes its ids in lower
 * case as well: one with capitals would come before all of those.
 */
final readonly class HookId
{
    /**
     * The id of a hook that came in now.
     */
    public static function next(): string
    {
        return Str::lower((string) Str::ulid());
    }
}
