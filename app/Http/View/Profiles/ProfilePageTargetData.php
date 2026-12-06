<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use App\Sessions\Data\ProfileRuleGroupResult;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile read in full: what kind of agent it is, the work it does, the driver it prefers, how many run, the rules it
 * works under and its scripts; a retired profile says only that.
 */
#[TypeScript]
final class ProfilePageTargetData extends Data
{
    public function __construct(
        public readonly ProfileKey $key,
        public readonly string $label,
        public readonly string $description,
        public readonly bool $isRetired,
        public readonly string|null $type,
        public readonly string|null $tier,
        public readonly string|null $tierDescription,
        public readonly DriverKey|null $preferredDriver,
        public readonly ProfileRuleGroupResult|Optional $rules,
        public readonly string|null $script,
    ) {}

    public static function retired(ProfileKey $key, string $label, string $description): self
    {
        return new self($key, $label, $description, true, null, null, null, null, Optional::create(), null);
    }
}
