<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Profiles\Data\ProfileDriverDefaultSet;
use App\Profiles\ProfileKey;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile as a page or an agent sees it: the key a start names, its name and what it does.
 */
#[TypeScript]
final class ProfileResource extends Resource
{
    public function __construct(
        public readonly ProfileKey $key,
        public readonly string $label,
        public readonly string $description,
        public readonly ProfileDriverDefaultSet|Optional $driverDefaults = new Optional(),
    ) {}
}
