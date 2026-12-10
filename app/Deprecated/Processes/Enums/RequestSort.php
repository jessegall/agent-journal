<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

use App\Deprecated\Shell\Models\ShellRequest;
use Illuminate\Database\Eloquent\Builder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
enum RequestSort: string
{
    case Newest = 'newest';
    case Operation = 'operation';

    /**
     * @param  Builder<ShellRequest>  $requests
     * @return Builder<ShellRequest>
     */
    public function apply(Builder $requests): Builder
    {
        return match ($this) {
            self::Newest => $requests->orderByDesc('created_at')->orderByDesc('id'),
            self::Operation => $requests->orderBy('operation')->orderBy('id'),
        };
    }
}
