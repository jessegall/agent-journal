<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Services\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a service of the Services page runs: the engine, every container the installation must run, or the agent
 * daemon's own containers.
 *
 * @deprecated
 */
#[TypeScript]
enum ServiceGroup: string
{
    case Engine = 'engine';
    case Agents = 'agents';
}
