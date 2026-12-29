<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\Attributes\OneLine;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Documents\Enums\DocumentStatus;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * The changes to a document; a field left out is not changed.
 */
final class UpdateDocumentData extends CommandData
{
    /**
     * @param  string|Optional  $title
     * @param  string|Optional  $abstract
     * @param  string|Optional  $body
     * @param  DocumentStatus|Optional  $status
     * @param  int|Optional  $textVersion  the version of the text the changes were written on; left out by who read none
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200), OneLine]
        public readonly string|Optional $title = new Optional(),
        #[Present, Max(400), OneLine]
        public readonly string|Optional $abstract = new Optional(),
        #[Present]
        public readonly string|Optional $body = new Optional(),
        public readonly DocumentStatus|Optional $status = new Optional(),
        public readonly int|Optional $textVersion = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $abstract = new Optional(),
        string|Optional $body = new Optional(),
        DocumentStatus|Optional $status = new Optional(),
        int|Optional $textVersion = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its status given.
     */
    public static function fromDocumentStatus(DocumentStatus $status): self
    {
        return self::new(status: $status);
    }
}
