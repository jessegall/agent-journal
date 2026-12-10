<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class FactoryResetText extends Data
{
    public function __construct(
        public readonly string $heading,
        public readonly string $headingDescription,
        public readonly string $group,
        public readonly string $title,
        public readonly string $description,
        public readonly string $action,
        public readonly string $question,
        public readonly string $warning,
        public readonly string $cancel,
        public readonly string $confirm,
        public readonly string $requestedTitle,
        public readonly string $requestedDescription,
    ) {}
}
