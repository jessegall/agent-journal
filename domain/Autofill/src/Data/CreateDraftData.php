<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A draft to make: the dialog's name, its fields and the sentence the agent drafts them from.
 */
final class CreateDraftData extends CommandData
{
    /**
     * @param  string  $dialog
     * @param  list<DraftFieldData>  $fields
     * @param  string  $sentence
     */
    public function __construct(
        #[Max(120)]
        public readonly string $dialog,
        #[DataCollectionOf(DraftFieldData::class)]
        public readonly array $fields,
        #[Trimmed]
        #[Max(2000)]
        public readonly string $sentence,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $dialog
     * @param  list<DraftFieldData>  $fields
     * @param  string  $sentence
     * @return static
     */
    public static function new(string $dialog, array $fields, string $sentence): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
