<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequest;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Data\RequestWindowData;
use App\Http\Pages\PageObject;
use App\Http\Pages\ShellRequest\Resolvers\ShellRequestDetailResolver;
use App\Http\Pages\ShellRequest\Resolvers\ShellRequestIdResolver;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ShellRequestPage extends PageObject
{
    public const string COMPONENT = 'processes/ShellRequest';

    public function __construct(
        #[Ulid, Resolver(ShellRequestIdResolver::class)]
        public readonly string $requestId,
        #[Resolver(ShellRequestDetailResolver::class)]
        public readonly ClosureLazy|RequestWindowData $detail,
    ) {}

    public function title(): string
    {
        return "Request {$this->requestId}";
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
