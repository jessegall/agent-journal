<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequest;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\Data\RequestWindowData;
use App\Http\Pages\PageObject;
use App\Http\Pages\ShellRequest\Resolvers\ShellRequestDetailDataResolver;
use App\Http\Pages\ShellRequest\Resolvers\ShellRequestIdDataResolver;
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
