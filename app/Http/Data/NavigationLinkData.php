<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One link of the journal's side menu: its label and where it goes.
 */
#[TypeScript]
final class NavigationLinkData extends Data
{
    public function __construct(public readonly string $label, public readonly string $href) {}
}
