<?php

declare(strict_types=1);

namespace App\Http\View\Profiles;

use App\Profiles\Models\Profile;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile in the list: its key, its label and what it is for.
 */
#[TypeScript]
final class ProfileRow extends Resource
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $description,
    ) {}

    public static function fromProfile(Profile $profile): self
    {
        return new self($profile->key, $profile->label, $profile->description);
    }
}
