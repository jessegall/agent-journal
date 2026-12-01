<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The switch that lets projects on other machines connect, as the Projects page saves it: the settings owner, group
 * and revision it was read at, the setting's key and whether it is on.
 */
#[TypeScript]
final class RemoteProjectsSwitch extends Data
{
    public function __construct(
        public readonly string $owner,
        public readonly string $group,
        public readonly int $revision,
        public readonly string $key,
        public readonly bool $isOn,
    ) {}
}
