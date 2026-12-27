<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Automation\Data\Builders\AutomationExampleDataBuilder;
use Domain\Automation\Enums\ExampleTab;
use Domain\Automation\Enums\ExampleTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of an example: its name, what it is for, when it runs and what it does.
 */
#[Buildable]
#[TypeScript]
final class AutomationExampleData extends JournalData
{
    use AutomationExampleDataBuilder;

    /**
     * @param  string  $key
     * @param  Icon  $icon
     * @param  ExampleTone  $tone
     * @param  list<ExampleTab>  $tabs
     * @param  string  $name
     * @param  string  $line
     * @param  Icon  $whenIcon
     * @param  string  $when
     * @param  Icon  $actionIcon
     * @param  string  $action
     * @param  Option<string>  $service  the integration it needs
     * @param  Icon  $serviceIcon
     */
    public function __construct(
        public readonly string $key,
        public readonly Icon $icon,
        public readonly ExampleTone $tone,
        public readonly array $tabs,
        public readonly string $name,
        public readonly string $line,
        public readonly Icon $whenIcon,
        public readonly string $when,
        public readonly Icon $actionIcon,
        public readonly string $action,
        public readonly Option $service,
        public readonly Icon $serviceIcon,
    ) {}
}
