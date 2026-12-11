<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Pages;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Tests\Fixtures\DataExits\Data\CartLine;
use Tests\Fixtures\DataExits\Data\OrderRecord;

/**
 * A page object: it goes to the frontend with what it holds.
 */
#[TypeScript]
final class NestedDataPage extends Data
{
    public function __construct(public readonly OrderRecord $order, public readonly CartLine $line) {}
}
