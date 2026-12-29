<?php

declare(strict_types=1);

namespace Domain\Machines;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Settings\Events\SettingUpdated;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Machines\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Machines\Commands\ConnectMachine\ConnectMachineCommand;
use Domain\Machines\Commands\MakeMachineKeys\MakeMachineKeysCommand;
use Domain\Machines\Commands\OfferMachine\OfferMachineCommand;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Commands\RenameMachine\RenameMachineCommand;
use Domain\Machines\Http\Pages\MachinesPage;
use Domain\Machines\Http\Settings\MachinesSection;
use Domain\Machines\Installers\MachineInstaller;
use Domain\Machines\Listeners\WriteMachineNetwork;
use Domain\Machines\Mcp\Tools\IndexMachinesTool;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\MachineNetwork;
use Domain\Machines\Support\MachineProviderSource;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The Machines domain: the computers that may connect to this journal.
 */
#[Registers(
    models: [
        'machine' => Machine::class,
        'machine-keys' => MachineKeys::class,
    ],
    commands: [
        ChangeMachineLimitCommand::class,
        MakeMachineKeysCommand::class,
        OfferMachineCommand::class,
        ConnectMachineCommand::class,
        RemoveMachineCommand::class,
        RecordMachineReportCommand::class,
        RenameMachineCommand::class,
    ],
    tools: [IndexMachinesTool::class],
    pages: [MachinesPage::class],
    extensions: [MachinesSection::class, MachineInstaller::class, MachineProviderSource::class],
)]
final readonly class MachinesDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('machines.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('machines.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class, ProjectsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [SettingUpdated::class => [WriteMachineNetwork::class]];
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
        return [MachineNetwork::declaration()];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
