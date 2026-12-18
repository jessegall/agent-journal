<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new document is made with.
 */
final class CreateDocumentData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $abstract  none for a document made without one
     * @param  Option<string>  $body  none for a document made before its text
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $title,
        #[Max(400)]
        public readonly Option $abstract = new None(),
        public readonly Option $body = new None(),
    ) {}
}
