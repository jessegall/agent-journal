<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tabs the examples of automations stand under.
 */
#[TypeScript]
enum ExampleTab: string
{
    use ComparesSelf;

    case All = 'all';
    case Code = 'code';
    case Tasks = 'tasks';
    case Reports = 'reports';
    case Alerts = 'alerts';

    /**
     * The word on the tab.
     */
    public function label(): string
    {
        return __("automation.example_tab.{$this->value}");
    }
}
