<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Resolvers;

use App\Models\CommandRules\CommandRequest;
use Illuminate\Database\Eloquent\Builder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum RequestSort: string
{
    case Newest = 'newest';
    case Operation = 'operation';

    /**
     * @param Builder<CommandRequest> $requests
     * @return Builder<CommandRequest>
     */
    public function apply(Builder $requests): Builder
    {
        return match ($this) {
            self::Newest => $requests->orderByDesc('created_at')->orderByDesc('id'),
            self::Operation => $requests->orderBy('operation')->orderBy('id'),
        };
    }
}
