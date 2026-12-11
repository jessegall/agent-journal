<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Profiles\Models\Profile;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile a new chat may start from: its name, and the program and model it names.
 */
#[TypeScript]
final class NewChatProfileData extends Data
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $program,
        public readonly string $model,
    ) {}

    /**
     * The choice of a profile.
     */
    public static function fromProfile(Profile $profile): self
    {
        return new self($profile->id, $profile->name, $profile->program, $profile->model);
    }
}
