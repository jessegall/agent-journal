<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Documents\Enums\DocumentStatus;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A document as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DocumentResource extends JournalResource implements ActionNotice, CreatedNotice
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
    #[Override]
    public function actionNotice(): string
    {
        return __('documents.resource.action_notice', ['number' => $this->number]);
    }

    /**
     * What the user reads once the document is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('documents.resource.created_notice');
    }
}
