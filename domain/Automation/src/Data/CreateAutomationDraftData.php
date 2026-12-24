<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\RecordReferenceText;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a draft starts with: the record it stands in, and the fields that are known already.
 */
final class CreateAutomationDraftData extends CommandData
{
    /**
     * @param  string  $place
     * @param  array<string, mixed>  $fields  title, limit, trigger and action, each with only what is known
     * @param  Option<string>  $requestKey
     */
    public function __construct(
        #[RecordReferenceText]
        public readonly string $place,
        public readonly array $fields = [],
        #[Max(100)]
        public readonly Option $requestKey = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $place
     * @param  array<string, mixed>  $fields
     * @return static
     */
    public static function new(string $place, array $fields = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
