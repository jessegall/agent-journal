<?php

declare(strict_types=1);

namespace App\Engine\Health\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the journal measures of itself, the heaviest first: that is the order its alerts show in.
 */
#[TypeScript]
enum HealthMeasure: string
{
    use ComparesSelf;
    case Rounds = 'rounds';
    case StoppedServices = 'stopped-services';
    case AgentImages = 'agent-images';
    case ToolkitImages = 'toolkit-images';
    case MachineProgram = 'machine-program';
    case PublicAddress = 'public-address';
    case DiskSpace = 'disk-space';
    case Memory = 'memory';
    case ServiceMemory = 'service-memory';
    case Blocked = 'blocked';
    case Queue = 'queue';
    case FailedJobs = 'failed-jobs';
    case SetAsideHooks = 'set-aside-hooks';
    case LeftCommands = 'left-commands';
    case Processor = 'processor';
    case DockerPriority = 'docker-priority';
    case AgentPriority = 'agent-priority';
    case SecondJournal = 'second-journal';
    case Copies = 'copies';
    case TemporaryFiles = 'temporary-files';

    case ChatFolders = 'chat-folders';

    case Database = 'database';
    case Pages = 'pages';
    case AgentSteps = 'agent-steps';
    case TerminalHooks = 'terminal-hooks';
    case TerminalRequests = 'terminal-requests';
    case CommandWait = 'command-wait';

    /**
     * What is measured, as the list of measures names it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Rounds => __('core.engine.health.measure.rounds'),
            self::StoppedServices => __('core.engine.health.measure.stopped_services'),
            self::AgentImages => __('core.engine.health.measure.agent_images'),
            self::ToolkitImages => __('core.engine.health.measure.toolkit_images'),
            self::MachineProgram => __('core.engine.health.measure.machine_program'),
            self::PublicAddress => __('core.engine.health.measure.public_address'),
            self::DiskSpace => __('core.engine.health.measure.disk_space'),
            self::Memory => __('core.engine.health.measure.memory'),
            self::ServiceMemory => __('core.engine.health.measure.service_memory'),
            self::Blocked => __('core.engine.health.measure.blocked'),
            self::Queue => __('core.engine.health.measure.queue'),
            self::FailedJobs => __('core.engine.health.measure.failed_jobs'),
            self::SetAsideHooks => __('core.engine.health.measure.set_aside_hooks'),
            self::LeftCommands => __('core.engine.health.measure.left_commands'),
            self::Processor => __('core.engine.health.measure.processor'),
            self::DockerPriority => __('core.engine.health.measure.docker_priority'),
            self::AgentPriority => __('core.engine.health.measure.agent_priority'),
            self::SecondJournal => __('core.engine.health.measure.second_journal'),
            self::Copies => __('core.engine.health.measure.copies'),
            self::TemporaryFiles => __('core.engine.health.measure.temporary_files'),
            self::ChatFolders => __('core.engine.health.measure.chat_folders'),
            self::Database => __('core.engine.health.measure.database'),
            self::Pages => __('core.engine.health.measure.pages'),
            self::AgentSteps => __('core.engine.health.measure.agent_steps'),
            self::TerminalHooks => __('core.engine.health.measure.terminal_hooks'),
            self::TerminalRequests => __('core.engine.health.measure.terminal_requests'),
            self::CommandWait => __('core.engine.health.measure.command_wait'),
        };
    }

    /**
     * What its alert says went wrong.
     */
    public function alertTitle(): string
    {
        return match ($this) {
            self::Rounds => __('core.engine.health.alert.rounds'),
            self::StoppedServices => __('core.engine.health.alert.stopped_services'),
            self::AgentImages => __('core.engine.health.alert.agent_images'),
            self::ToolkitImages => __('core.engine.health.alert.toolkit_images'),
            self::MachineProgram => __('core.engine.health.alert.machine_program'),
            self::PublicAddress => __('core.engine.health.alert.public_address'),
            self::DiskSpace => __('core.engine.health.alert.disk_space'),
            self::Memory => __('core.engine.health.alert.memory'),
            self::ServiceMemory => __('core.engine.health.alert.service_memory'),
            self::Blocked => __('core.engine.health.alert.blocked'),
            self::Queue => __('core.engine.health.alert.queue'),
            self::FailedJobs => __('core.engine.health.alert.failed_jobs'),
            self::SetAsideHooks => __('core.engine.health.alert.set_aside_hooks'),
            self::LeftCommands => __('core.engine.health.alert.left_commands'),
            self::Processor => __('core.engine.health.alert.processor'),
            self::DockerPriority => __('core.engine.health.alert.docker_priority'),
            self::AgentPriority => __('core.engine.health.alert.agent_priority'),
            self::SecondJournal => __('core.engine.health.alert.second_journal'),
            self::Copies => __('core.engine.health.alert.copies'),
            self::TemporaryFiles => __('core.engine.health.alert.temporary_files'),
            self::ChatFolders => __('core.engine.health.alert.chat_folders'),
            self::Database => __('core.engine.health.alert.database'),
            self::Pages => __('core.engine.health.alert.pages'),
            self::AgentSteps => __('core.engine.health.alert.agent_steps'),
            self::TerminalHooks => __('core.engine.health.alert.terminal_hooks'),
            self::TerminalRequests => __('core.engine.health.alert.terminal_requests'),
            self::CommandWait => __('core.engine.health.alert.command_wait'),
        };
    }

    /**
     * What it counts in.
     */
    public function unit(): HealthUnit
    {
        return match ($this) {
            self::Memory,
            self::Copies,
            self::TemporaryFiles,
            self::ChatFolders,
            self::Database => HealthUnit::Bytes,
            self::Processor => HealthUnit::Percent,
            self::FailedJobs => HealthUnit::PerHour,
            self::TerminalRequests => HealthUnit::PerMinute,
            self::Rounds,
            self::Blocked,
            self::Pages,
            self::AgentSteps,
            self::TerminalHooks,
            self::CommandWait => HealthUnit::Seconds,
            self::DiskSpace, self::Queue, self::LeftCommands, self::SetAsideHooks, self::SecondJournal, self::DockerPriority,
            self::AgentPriority, self::ServiceMemory, self::StoppedServices,
            self::AgentImages, self::ToolkitImages, self::MachineProgram, self::PublicAddress => HealthUnit::Count,
        };
    }

    /**
     * What makes it go over its limit when that is over its own limit too, so both are one alert.
     *
     * @return list<self>
     */
    public function possibleCauses(): array
    {
        return match ($this) {
            self::SecondJournal => [self::Memory, self::Processor],
            self::Pages, self::AgentSteps, self::TerminalHooks => [self::Memory, self::Blocked, self::Processor],
            self::CommandWait => [self::Memory],
            default => [],
        };
    }
}
