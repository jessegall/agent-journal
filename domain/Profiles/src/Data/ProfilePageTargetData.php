<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Data\ProfileRuleGroupResult;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile read in full: the work it does, the driver it prefers, how many run, the rules it
 * works under and its scripts; a retired profile says only that.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfilePageTargetData extends Data
{
    public function __construct(
        public readonly StartProfileKey $key,
        public readonly string $label,
        public readonly string $description,
        public readonly bool $isRetired,
        public readonly string|null $tier,
        public readonly string|null $tierDescription,
        public readonly DriverKey|null $preferredDriver,
        public readonly ProfileRuleGroupResult|Optional $rules,
        public readonly string|null $script = null,
    ) {}

    public static function retired(StartProfileKey $key, string $label, string $description): self
    {
        return new self($key, $label, $description, true, null, null, null, Optional::create());
    }
}
