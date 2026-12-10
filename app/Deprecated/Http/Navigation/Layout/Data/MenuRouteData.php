<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use App\Deprecated\Settings\Enums\ActionMethod;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An item that opens a page or sends an action at the address, by the method.
 *
 * @deprecated
 */
#[TypeScript]
final class MenuRouteData extends Data
{
    public function __construct(
        public readonly string $href,
        public readonly ActionMethod $method,
        #[LiteralTypeScriptType("'route'")]
        public readonly string $type = 'route',
    ) {}
}
