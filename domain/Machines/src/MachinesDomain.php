<?php

declare(strict_types=1);

namespace Domain\Machines;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\DomainSwitches\Events\DomainsReloaded;
use App\Engine\DomainSwitches\Events\DomainSwitchUpdated;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\SettingDeclaration;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Machines\Commands\ApproveMachine\ApproveMachineCommand;
use Domain\Machines\Commands\ApproveMachineRoom\ApproveMachineRoomCommand;
use Domain\Machines\Commands\ChangeMachineLimit\ChangeMachineLimitCommand;
use Domain\Machines\Commands\ConnectMachine\ConnectMachineCommand;
use Domain\Machines\Commands\EnrollMachine\EnrollMachineCommand;
use Domain\Machines\Commands\HearConnectionService\HearConnectionServiceCommand;
use Domain\Machines\Commands\KeepProgram\KeepProgramCommand;
use Domain\Machines\Commands\MakeMachineKeys\MakeMachineKeysCommand;
use Domain\Machines\Commands\NoteQuietWorker\NoteQuietWorkerCommand;
use Domain\Machines\Commands\NoteSilentService\NoteSilentServiceCommand;
use Domain\Machines\Commands\OfferMachine\OfferMachineCommand;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Commands\RaiseServiceRevision\RaiseServiceRevisionCommand;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Commands\RecordMachineGone\RecordMachineGoneCommand;
use Domain\Machines\Commands\RecordMachineProgramRefused\RecordMachineProgramRefusedCommand;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Commands\RecordMachineRoom\RecordMachineRoomCommand;
use Domain\Machines\Commands\RecordMachineTwice\RecordMachineTwiceCommand;
use Domain\Machines\Commands\RemoveMachine\RemoveMachineCommand;
use Domain\Machines\Commands\RenameMachine\RenameMachineCommand;
use Domain\Machines\Commands\SendProgram\SendProgramCommand;
use Domain\Machines\Commands\StopMachineRight\StopMachineRightCommand;
use Domain\Machines\Commands\TellLineRequests\TellLineRequestsCommand;
use Domain\Machines\Http\Extensions\ConnectMachineSpotlight;
use Domain\Machines\Http\Pages\MachinePage;
use Domain\Machines\Http\Pages\MachinesPage;
use Domain\Machines\Http\Settings\MachinesSection;
use Domain\Machines\Installers\MachineInstaller;
use Domain\Machines\Jobs\FetchWantedProgram;
use Domain\Machines\Jobs\NoticeSilentService;
use Domain\Machines\Listeners\TellConnectionsOfSwitches;
use Domain\Machines\Listeners\WriteMachineNetwork;
use Domain\Machines\Mcp\Tools\IndexMachinesTool;
use Domain\Machines\Menus\MachineChoiceMenu;
use Domain\Machines\Menus\MachineConnectedMenu;
use Domain\Machines\Menus\MachineInstallMenu;
use Domain\Machines\Menus\MachineSetupMenu;
use Domain\Machines\Menus\MachineStopMenu;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Models\MachineLineRequest;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ConnectDoors;
use Domain\Machines\Support\MachineNetwork;
use Domain\Machines\Support\MachineProgramGauge;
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
        'machine-line-request' => MachineLineRequest::class,
        'machine-log-line' => MachineLogLine::class,
        'machine-offer' => MachineOffer::class,
        'machine-program' => MachineProgram::class,
    ],
    commands: [
        ChangeMachineLimitCommand::class,
        MakeMachineKeysCommand::class,
        OfferMachineCommand::class,
        OfferProcessLineCommand::class,
        EnrollMachineCommand::class,
        ApproveMachineCommand::class,
        ApproveMachineRoomCommand::class,
        RecordMachineTwiceCommand::class,
        RecordMachineRoomCommand::class,
        RecordMachineGoneCommand::class,
        RecordMachineConnectionCommand::class,
        RaiseServiceRevisionCommand::class,
        HearConnectionServiceCommand::class,
        ConnectMachineCommand::class,
        RemoveMachineCommand::class,
        RecordMachineReportCommand::class,
        RenameMachineCommand::class,
        StopMachineRightCommand::class,
        SendProgramCommand::class,
        RecordMachineProgramRefusedCommand::class,
        NoteSilentServiceCommand::class,
        NoteQuietWorkerCommand::class,
        TellLineRequestsCommand::class,
        KeepProgramCommand::class,
    ],
    tools: [IndexMachinesTool::class],
    pages: [MachinesPage::class, MachinePage::class],
    extensions: [
        ConnectMachineSpotlight::class,
        MachinesSection::class,
        MachineInstaller::class,
        MachineProviderSource::class,
        MachineLogLine::class,
        FetchWantedProgram::class,
        MachineProgramGauge::class,
        NoticeSilentService::class,
        MachineChoiceMenu::class,
        MachineConnectedMenu::class,
        MachineInstallMenu::class,
        MachineSetupMenu::class,
        MachineStopMenu::class,
    ],
)]
final readonly class MachinesDomain implements Domain
{
    /**
     * The folder under resources with what the journal ships for connected machines.
     */
    public const string RESOURCES = 'machines';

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
        return [
            SettingUpdated::class => [WriteMachineNetwork::class, TellConnectionsOfSwitches::class],
            DomainSwitchUpdated::class => [TellConnectionsOfSwitches::class],
            DomainsReloaded::class => [TellConnectionsOfSwitches::class],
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
        $label = __('machines.log_kept');
        $description = __('machines.log_kept_description');
        $unit = __('machines.log_kept_unit');

        return [
            MachineNetwork::declaration(),
            ConnectDoors::declaration(),
            SettingDeclaration::number(MachineLogLine::KEPT, $label, $description, MachineLogLine::KEPT_DEFAULT, $unit),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
