<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Http\Pages\Contracts\ActionNotice;
use Domain\Documents\Enums\DocumentStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A document as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DocumentResource extends Resource implements ActionNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $abstract,
        public readonly string $body,
        public readonly DocumentStatus $status,
    ) {}

    /**
     * The notice that says the document is saved.
     */
    public function actionNotice(): string
    {
        return "Doc {$this->number} saved.";
    }
}
