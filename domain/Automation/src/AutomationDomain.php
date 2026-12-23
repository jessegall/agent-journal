<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\FailAutomationRun\FailAutomationRunCommand;
use Domain\Automation\Commands\PerformAutomationRun\PerformAutomationRunCommand;
use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Http\AutomationCommandGuard;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Listeners\LookForSaidWords;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Override;

/**
 * The Automation domain: what the journal does by itself, at a time or when someone says something, in a record of any
 * domain.
 */
#[Registers(
    models: [
        'automation' => Automation::class,
        'automation_run' => AutomationRun::class,
    ],
    commands: [
        CreateAutomationCommand::class,
        UpdateAutomationCommand::class,
        SwitchAutomationCommand::class,
        DeleteAutomationCommand::class,
        RunAutomationCommand::class,
        PerformAutomationRunCommand::class,
        FailAutomationRunCommand::class,
    ],
    extensions: [AutomationCommandGuard::class, StartDueAutomations::class],
)]
final readonly class AutomationDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('automation.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('automation.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function listeners(): array
    {
        return [BusMessage::class => [LookForSaidWords::class]];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
