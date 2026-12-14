<?php

declare(strict_types=1);

namespace Domain\Skills\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A skill as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SkillResource extends JournalResource implements ActionNotice, CreatedNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $folderName,
        public readonly string $description,
        public readonly string $body,
        public readonly bool $isRequired,
    ) {}

    /**
     * The notice that says whether the skill is now required.
     */
    #[Override]
    public function actionNotice(): string
    {
        $setting = $this->isRequired ? 'required' : 'optional';

        return __('skills.resource.action_notice', ['name' => $this->name, 'setting' => $setting]);
    }

    /**
     * What the user reads once the skill is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('skills.resource.created_notice');
    }
}
