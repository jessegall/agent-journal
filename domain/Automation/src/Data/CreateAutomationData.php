<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\RecordReferenceText;
use Domain\Automation\Enums\Limit;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a new automation is made with: its name, the record it stands in, when it runs, what it does and how
 * often at most.
 */
final class CreateAutomationData extends CommandData
{
    use NamedByWork;

    /**
     * The most characters a title has.
     */
    public const int TITLE_LIMIT = 120;

    /**
     * The most characters the key of a request has.
     */
    public const int REQUEST_KEY_LIMIT = 100;

    /**
     * @param  string  $title
     * @param  string  $place
     * @param  TriggerData  $trigger
     * @param  ChosenActionData  $action
     * @param  Limit  $limit
     * @param  Option<string>  $requestKey
     * @param  array<string, array<string, mixed>|null>  $integrations  the integrations it uses, by their reference
     */
    public function __construct(
        #[Trimmed]
        #[Present, Max(self::TITLE_LIMIT)]
        public readonly string $title,
        #[RecordReferenceText]
        public readonly string $place,
        public readonly TriggerData $trigger,
        #[ChildValue]
        public readonly ChosenActionData $action,
        public readonly Limit $limit = Limit::None,
        #[Max(self::REQUEST_KEY_LIMIT)]
        public readonly Option $requestKey = new None(),
        public readonly array $integrations = [],
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $title,
        string $place,
        TriggerData $trigger,
        ChosenActionData $action,
        Limit $limit = Limit::None,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
