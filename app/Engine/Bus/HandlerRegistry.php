<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Bus\Exceptions\CommandNameTaken;
use App\Engine\Bus\Exceptions\HandlerMissing;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\Drivers\Accounts\Commands\CancelAccountLogin\CancelAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Commands\DeleteAccount\DeleteAccountCommand;
use App\Engine\Drivers\Accounts\Commands\FinishAccountLogin\FinishAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\RecordAccountUsage\RecordAccountUsageCommand;
use App\Engine\Drivers\Accounts\Commands\RecordUsageLimits\RecordUsageLimitsCommand;
use App\Engine\Drivers\Accounts\Commands\ShowAccountLoginChallenge\ShowAccountLoginChallengeCommand;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode\SubmitAccountLoginCodeCommand;
use App\Engine\Drivers\Accounts\Commands\UpdateAccount\UpdateAccountCommand;
use App\Engine\Options\Option;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Commands\UpdateStaleActorPresences\UpdateStaleActorPresencesCommand;
use App\Engine\Projects\Commands\DeleteScratchVolume\DeleteScratchVolumeCommand;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\CreateRemovedText\CreateRemovedTextCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Commands\UpdateAgentPublication\UpdateAgentPublicationCommand;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Commands\DeleteLink\DeleteLinkCommand;
use App\Engine\Reflection\Reflector;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Commands\RecordDriverImage\RecordDriverImageCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\RecordToolRefusal\RecordToolRefusalCommand;
use App\Engine\Sessions\Commands\StartFreshSession\StartFreshSessionCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Settings\Commands\ResetSetting\ResetSettingCommand;
use App\Engine\Settings\Commands\ResetSettings\ResetSettingsCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Commands\LearnShellClassification\LearnShellClassificationCommand;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\Updates\Commands\NotifyUpdateChange\NotifyUpdateChangeCommand;
use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Engine\Updates\Commands\RequestUninstall\RequestUninstallCommand;
use App\Engine\Updates\Commands\RequestUpdate\RequestUpdateCommand;
use Illuminate\Support\Collection;

/**
 * Which handler runs which command, read from the #[Handles] of every handler the domains list.
 */
final class HandlerRegistry
{
    /**
     * The engine's own commands, beside the domains' commands.
     *
     * @var list<class-string<Command>>
     */
    private const array ENGINE_COMMANDS = [
        CreateFirstUserCommand::class,
        ConfirmTwoStepCommand::class,
        CreateLinkCommand::class,
        DeleteLinkCommand::class,
        RecordAgentSessionCommand::class,
        RecordDriverImageCommand::class,
        StartFreshSessionCommand::class,
        CreateAccountCommand::class,
        CreateLocalAccountCommand::class,
        DeleteAccountCommand::class,
        UpdateAccountCommand::class,
        RecordAccountUsageCommand::class,
        RecordUsageLimitsCommand::class,
        StartAccountLoginCommand::class,
        ShowAccountLoginChallengeCommand::class,
        FinishAccountLoginCommand::class,
        SubmitAccountLoginCodeCommand::class,
        CancelAccountLoginCommand::class,
        UpdateSettingCommand::class,
        ResetSettingCommand::class,
        ResetSettingsCommand::class,
        CreateDriverRunCommand::class,
        EndDriverRunCommand::class,
        ComparePublicationCommand::class,
        DeleteScratchVolumeCommand::class,
        ReserveScratchVolumeCommand::class,
        CreatePublicationVersionCommand::class,
        CreateRemovedTextCommand::class,
        PublishAgentFilesCommand::class,
        UpdateAgentPublicationCommand::class,
        StopDriverRunCommand::class,
        RecordHookCallCommand::class,
        ReceiveHookCallCommand::class,
        RecordFileChangesCommand::class,
        RecordToolRefusalCommand::class,
        FinishProcessCommand::class,
        CreateBackgroundProcessCommand::class,
        StopProcessCommand::class,
        RecordShellSegmentsCommand::class,
        RecordShellSegmentSignalCommand::class,
        RecordActorPresenceCommand::class,
        UpdateStaleActorPresencesCommand::class,
        MarkActorOfflineCommand::class,
        RecordSetupProgressCommand::class,
        RecordServedRequestCommand::class,
        RecordSystemLogEntryCommand::class,
        UpdateDomainSwitchCommand::class,
        LearnShellClassificationCommand::class,
        ListenHookCommand::class,
        ListenEventCommand::class,
        PushRootStatesCommand::class,
        NotifyUpdateChangeCommand::class,
        RequestFactoryResetCommand::class,
        RequestUninstallCommand::class,
        RequestUpdateCommand::class,
    ];

    /**
     * @var array<class-string<Command>, class-string<CommandHandler>>
     */
    private array $handlers;

    /**
     * @var array<string, class-string<Command>>
     */
    private array $commandsByName;

    public function __construct(private readonly DomainRegistry $domains) {}

    /**
     * The handler class of a command.
     *
     * @param  class-string<Command>  $command
     * @return class-string<CommandHandler>
     */
    public function handlerOf(string $command): string
    {
        return $this->all()[$command] ?? throw HandlerMissing::for($command);
    }

    /**
     * The command a registered handler handles, by the command's short class name; none for a name no handler handles.
     *
     * @param  string  $name
     * @return Option<class-string<Command>>
     */
    public function commandNamed(string $name): Option
    {
        $commands = $this->commandsByName ??= self::byName(array_keys($this->all()));

        return Option::fromValue($commands[$name] ?? null);
    }

    /**
     * Every handler by the command it handles, found once.
     *
     * @return array<class-string<Command>, class-string<CommandHandler>>
     */
    private function all(): array
    {
        return $this->handlers ??= $this->handlersByCommand();
    }

    /**
     * The handler beside every command of the engine and of the domains that run, by the command.
     *
     * @return array<class-string<Command>, class-string<CommandHandler>>
     */
    private function handlersByCommand(): array
    {
        $domainCommands = $this->domains->classesOf(Domain::class, self::commandsOf(...));

        $commands = [...self::ENGINE_COMMANDS, ...$domainCommands];

        $handlers = [];

        foreach ($commands as $command) {
            $handlers[$command] = self::handlerBeside($command);
        }

        return $handlers;
    }

    /**
     * The handler beside a command: <Verb><Model>Handler in the command's own namespace, which must handle it.
     *
     * @param  class-string<Command>  $command
     * @return class-string<CommandHandler>
     */
    private static function handlerBeside(string $command): string
    {
        $handler = substr($command, 0, -strlen('Command')).'Handler';

        if (! self::isHandlerOf($handler, $command)) {
            throw HandlerMissing::for($command);
        }

        return $handler;
    }

    /**
     * Whether the class is a command handler marked as handling the command.
     *
     * @param  string  $handler
     * @param  string  $command
     *
     * @phpstan-assert-if-true class-string<CommandHandler> $handler
     *
     * @return bool
     */
    private static function isHandlerOf(string $handler, string $command): bool
    {
        $isHandler = Reflector::isExistingClass($handler) && Reflector::matchesType(
            $handler,
            CommandHandler::class,
        );

        return $isHandler && Reflector::of($handler)->attribute(Handles::class)->command === $command;
    }

    /**
     * The commands the domain has.
     *
     * @param  Domain  $domain
     * @return list<class-string<Command>>
     */
    private static function commandsOf(Domain $domain): array
    {
        return $domain->commands();
    }

    /**
     * The commands a page or tool may run by their short class name, refusing two of one name; an internal command is
     * left out.
     *
     * @param  list<class-string<Command>>  $commands
     * @return array<string, class-string<Command>>
     */
    private static function byName(array $commands): array
    {
        $named = [];
        $offered = new Collection($commands)->reject(Reflector::isStrictSubtype(?, InternalCommand::class));

        foreach ($offered as $command) {
            $name = class_basename($command);
            $taken = $named[$name] ?? null;

            if ($taken !== null) {
                throw CommandNameTaken::for($name, $taken, $command);
            }

            $named[$name] = $command;
        }

        return $named;
    }
}
