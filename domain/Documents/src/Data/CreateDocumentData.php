<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new document is made with.
 */
final class CreateDocumentData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Present, Max(400)]
        public readonly string $abstract,
        #[Present]
        public readonly string $body,
    ) {}
}
