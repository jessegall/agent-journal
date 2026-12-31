<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\Attributes\OneLine;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Documents\Enums\DocumentType;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What an agent hands in on its work.
 */
final class HandInReportData extends CommandData
{
    /**
     * @param  string  $title
     * @param  string  $abstract  what came out of the work, in one sentence
     * @param  string  $body
     * @param  DocumentType  $type  a document for what the user comes back to, a report for what came out of the work
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        #[OneLine]
        public readonly string $title,
        #[Trimmed]
        #[Max(400)]
        #[OneLine]
        public readonly string $abstract,
        public readonly string $body,
        public readonly DocumentType $type,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $title,
        string $abstract,
        string $body,
        DocumentType $type = DocumentType::Report,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The document that holds what is handed in.
     */
    public function document(): CreateDocumentData
    {
        return CreateDocumentData::new($this->title, $this->abstract, $this->body);
    }
}
