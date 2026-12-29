<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Data\Attributes\OneLine;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new document is made with.
 */
final class CreateDocumentData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $abstract  none for a document made without one
     * @param  Option<string>  $body  none for a document made before its text
     */
    public function __construct(
        #[Trimmed]
        #[Max(200), OneLine]
        public readonly string $title,
        #[Max(400), OneLine]
        public readonly Option $abstract,
        public readonly Option $body,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $abstract
     * @param  string|Option<string>|null  $body
     * @return static
     */
    public static function new(
        string $title,
        string|Option|null $abstract = null,
        string|Option|null $body = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
