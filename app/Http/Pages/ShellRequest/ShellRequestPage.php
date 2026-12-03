<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequest;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Data\RequestWindowData;
use App\Http\Pages\ShellRequest\Resolvers\ShellRequestDetailResolver;
use App\Http\Pages\ShellRequest\Resolvers\ShellRequestIdResolver;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ShellRequestPage extends Data
{
    public function __construct(
        #[Ulid, Resolver(ShellRequestIdResolver::class)]
        public readonly string $requestId,
        #[Resolver(ShellRequestDetailResolver::class, isLazy: true)]
        public readonly Lazy|RequestWindowData $detail,
    ) {}

    public function title(): string
    {
        return "Request {$this->requestId}";
    }
}
