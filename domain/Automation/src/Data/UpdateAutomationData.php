<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use Domain\Automation\Enums\Limit;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * An automation as its form sends it back, with the version the form was opened on.
 */
final class UpdateAutomationData extends CommandData
{
    use NamedByWork;

    /**
     * @param  string  $title
     * @param  TriggerData  $trigger
     * @param  ChosenActionData  $action
     * @param  int  $version
     * @param  Limit  $limit
     * @param  array<string, array<string, mixed>|null>  $integrations  only those that change
     */
    public function __construct(
        #[Trimmed]
        #[Present, Max(CreateAutomationData::TITLE_LIMIT)]
        public readonly string $title,
        public readonly TriggerData $trigger,
        #[ChildValue]
        public readonly ChosenActionData $action,
        #[Min(1)]
        public readonly int $version,
        public readonly Limit $limit = Limit::None,
        public readonly array $integrations = [],
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $title,
        TriggerData $trigger,
        ChosenActionData $action,
        int $version,
        Limit $limit = Limit::None,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
