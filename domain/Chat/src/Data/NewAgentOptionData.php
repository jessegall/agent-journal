<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An option of a choice for a new agent, with the driver, model and effort it brings when it brings them.
 */
#[TypeScript]
final class NewAgentOptionData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  Option<string>  $driver
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<string>  $line  what the option is for, below its name
     * @param  Option<DriverMarkData>  $mark  the driver it runs on
     * @param  Option<string>  $note  its model and effort in words
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly Option $driver = new None(),
        public readonly Option $model = new None(),
        public readonly Option $effort = new None(),
        public readonly Option $line = new None(),
        public readonly Option $mark = new None(),
        public readonly Option $note = new None(),
    ) {}
}
