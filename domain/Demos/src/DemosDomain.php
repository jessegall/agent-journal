<?php

declare(strict_types=1);

namespace Domain\Demos;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Core\Agents\AgentsDomain;
use Domain\Demos\Commands\CheckDemoRun\CheckDemoRunCommand;
use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Commands\DeleteDemo\DeleteDemoCommand;
use Domain\Demos\Commands\FailDemoRun\FailDemoRunCommand;
use Domain\Demos\Commands\ForgetDemoContainers\ForgetDemoContainersCommand;
use Domain\Demos\Commands\IssueDemoTicket\IssueDemoTicketCommand;
use Domain\Demos\Commands\KeepDemoContainers\KeepDemoContainersCommand;
use Domain\Demos\Commands\NoteDemoUse\NoteDemoUseCommand;
use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Commands\SettleDemo\SettleDemoCommand;
use Domain\Demos\Commands\StartDemo\StartDemoCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Commands\TakeDemoTicket\TakeDemoTicketCommand;
use Domain\Demos\Dispatchers\DemoStopDispatcher;
use Domain\Demos\Http\Pages\DemoOpenPage;
use Domain\Demos\Http\Pages\DemoShowPage;
use Domain\Demos\Jobs\SettleDueDemos;
use Domain\Demos\Listeners\ApplyDockerAccessToDemos;
use Domain\Demos\Listeners\DeleteDemosOfDeletedProject;
use Domain\Demos\Mcp\Tools\CreateDemoTool;
use Domain\Demos\Models\Demo;
use Domain\Demos\Models\DemoTicket;
use Domain\Demos\States\DemosRootState;
use Domain\Demos\Support\DemoRuntime;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Events\ProjectDockerAccessChanged;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The Demos domain: a commit of a project run as a closed app that stops when nobody looks.
 */
#[Registers(
    models: [
        'demo' => Demo::class,
        'demo_ticket' => DemoTicket::class,
    ],
    tools: [CreateDemoTool::class],
    pages: [DemoOpenPage::class, DemoShowPage::class],
    commands: [
        CreateDemoCommand::class,
        StartDemoCommand::class,
        StopDemoCommand::class,
        DeleteDemoCommand::class,
        NoteDemoUseCommand::class,
        CheckDemoRunCommand::class,
        KeepDemoContainersCommand::class,
        ReadyDemoRunCommand::class,
        FailDemoRunCommand::class,
        ForgetDemoContainersCommand::class,
        SettleDemoCommand::class,
        IssueDemoTicketCommand::class,
        TakeDemoTicketCommand::class,
    ],
    extensions: [SettleDueDemos::class, DemoRuntime::class],
    states: [DemosRootState::class],
    dispatchers: [DemoStopDispatcher::class],
)]
final readonly class DemosDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('demos.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('demos.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [AgentsDomain::class, ProjectsDomain::class]);
    }

    #[Override]
    public function listeners(): array
    {
        return [
            ProjectDockerAccessChanged::class => [ApplyDockerAccessToDemos::class],
            ProjectDeleted::class => [DeleteDemosOfDeletedProject::class],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
