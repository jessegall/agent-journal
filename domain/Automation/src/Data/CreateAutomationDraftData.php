<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\RecordReferenceText;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a draft starts with: the record it stands in, the example it comes from, and the fields that are known already.
 */
final class CreateAutomationDraftData extends CommandData
{
    /**
     * The most characters of a sentence that is read.
     */
    public const int SENTENCE_LIMIT = 1_000;

    /**
     * @param  string  $place
     * @param  array<string, mixed>  $fields  title, limit, trigger and action, each with only what is known
     * @param  Option<string>  $requestKey
     * @param  Option<string>  $example  the key of the example it is filled in from; the fields go over it
     * @param  Option<string>  $sentence  the words somebody asked for it with; the fields go over what they say
     */
    public function __construct(
        #[RecordReferenceText]
        public readonly string $place,
        #[RawData('a draft as it was filled in')]
        public readonly array $fields = [],
        #[Max(CreateAutomationData::REQUEST_KEY_LIMIT)]
        public readonly Option $requestKey = new None(),
        #[Max(40)]
        public readonly Option $example = new None(),
        #[Max(self::SENTENCE_LIMIT)]
        public readonly Option $sentence = new None(),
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

    /**
     * The zone the times of the draft are meant in: the one given with its trigger, or else that of the journal.
     */
    public function timezone(): string
    {
        return Option::fromValue(data_get($this->fields, 'trigger.timezone'))->filter(is_string(...))
            ->getOrElse(date_default_timezone_get());
    }
}
