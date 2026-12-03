<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Profiles\Models\Profile;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile in the list: its key, its label and what it is for.
 */
#[TypeScript]
final class ProfileRow extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
    ) {}

    /**
     * The profile as its Resource gives it.
     */
    public static function fromProfile(Profile $profile): self
    {
        return self::from($profile->asResource());
    }
}
