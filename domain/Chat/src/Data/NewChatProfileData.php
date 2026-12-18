<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Domain\Profiles\Resources\ProfileResource;

/**
 * A profile a new chat may start from: its name, and the program, model and effort it names.
 */
#[TypeScript]
final class NewChatProfileData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $program,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The choice of a profile.
     */
    public static function fromProfile(ProfileResource $profile): self
    {
        return new self($profile->id, $profile->name, $profile->program->key(), $profile->model, $profile->effort);
    }
}
