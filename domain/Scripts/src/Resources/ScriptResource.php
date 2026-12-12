<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A script as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptResource extends JournalResource implements ActionNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $source,
    ) {}

    /**
     * The notice that says the script is saved.
     */
    public function actionNotice(): string
    {
        return "{$this->name} saved.";
    }
}
