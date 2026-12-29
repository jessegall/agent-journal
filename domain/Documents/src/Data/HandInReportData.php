<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\Attributes\OneLine;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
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
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $title, string $abstract, string $body): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The document that holds the report.
     */
    public function document(): CreateDocumentData
    {
        return CreateDocumentData::new($this->title, $this->abstract, $this->body);
    }
}
