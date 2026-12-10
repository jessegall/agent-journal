<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequest;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\Data\RequestWindowData;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\ShellRequest\Resolvers\ShellRequestDetailDataResolver;
use App\Deprecated\Http\Pages\ShellRequest\Resolvers\ShellRequestIdDataResolver;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class ShellRequestPage extends PageObject
{
    public const string COMPONENT = 'processes/ShellRequest';

    public function __construct(
        #[Ulid, DataResolver(ShellRequestIdDataResolver::class)]
        public readonly string $requestId,
        #[DataResolver(ShellRequestDetailDataResolver::class)]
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
