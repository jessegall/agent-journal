<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Connections\Data\ConnectProjectWindowData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The connected projects the Projects page shows the owner, or why they cannot be read: the journal's own address is
 * set wrong. Exactly one of the two is there.
 */
#[TypeScript]
final class ConnectionsView extends Data
{
    public function __construct(
        public readonly ConnectProjectWindowData|Optional $projects = new Optional(),
        public readonly string|Optional $refusal = new Optional(),
    ) {}
}
