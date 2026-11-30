<?php

declare(strict_types=1);

namespace App\Http\View\Settings;

use App\Connections\Data\ConnectProjectWindowData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The connected projects Settings shows the owner, or why they cannot be read: the journal's own address is set wrong.
 */
#[TypeScript]
final class ConnectionsView extends Data
{
    public function __construct(
        public readonly ConnectProjectWindowData|null $projects,
        public readonly string|null $refusal,
    ) {}
}
