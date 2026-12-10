<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Data\InstallationUpdateData;

/**
 * An update bar read with the updater's latest status when it has one.
 *
 * @deprecated
 */
#[TypeScript]
final class InstallationUpdateNoticeData extends Data
{
    public function __construct(
        public readonly bool $isAvailable,
        public readonly InstallationUpdateData|Optional $current,
        public readonly bool $isInvalid = false,
    ) {}
}
