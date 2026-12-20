<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Profiles\Contracts\ProfileContract;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile a new chat may start from: its name, and the driver, model and effort it names.
 */
#[TypeScript]
final class NewChatProfileData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $driver,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The choice of a profile.
     */
    public static function fromProfile(ProfileContract $profile): self
    {
        return new self($profile->id, $profile->name, $profile->driver->key(), $profile->model, $profile->effort);
    }
}
