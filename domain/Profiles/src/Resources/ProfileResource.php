<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Profiles\Data\ProfileAccessData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A profile as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProfileResource extends JournalResource implements ActionNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $program,
        public readonly string $model,
        public readonly string $brief,
        public readonly ProfileAccessData $access,
    ) {}

    /**
     * The notice that says the profile is saved.
     */
    public function actionNotice(): string
    {
        return "Profile {$this->number} saved.";
    }
}
