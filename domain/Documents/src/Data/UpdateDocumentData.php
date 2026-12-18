<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Domain\Documents\Enums\DocumentStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a document; a field left out is not changed.
 */
final class UpdateDocumentData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200)]
        public readonly string|Optional $title = new Optional(),
        #[Max(400)]
        public readonly string|Optional $abstract = new Optional(),
        public readonly string|Optional $body = new Optional(),
        public readonly DocumentStatus|Optional $status = new Optional(),
    ) {}

    /**
     * The value with only its status given.
     */
    public static function fromDocumentStatus(DocumentStatus $status): self
    {
        return self::from(['status' => $status]);
    }
}
