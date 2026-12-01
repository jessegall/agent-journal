<?php

declare(strict_types=1);

namespace App;

use App\Accounts\Commands\CancelAccountStarts\CancelAccountStartsHandler;
use App\Accounts\Enums\CommandEntry;
use App\Agents\Commands\CheckDriverBuild\CheckDriverBuildHandler;
use App\Agents\Commands\ContinueStart\ContinueStartCommand;
use App\Agents\Commands\OpenAgentRuntime\OpenAgentRuntimeCommand;
use App\Agents\Commands\ProbeClaimedStart\ProbeClaimedStartCommand;
use App\Agents\Commands\ProbeClaimedStart\ProbeClaimedStartHandler;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Drivers\Commands\OpenHeadlessTurn\OpenHeadlessTurnHandler;
use App\Agents\Drivers\Commands\OpenJournalStart\OpenJournalStartHandler;
use App\Agents\Drivers\Commands\RecordOwnTerminal\RecordOwnTerminalCommand;
use App\Bus\CommandOwner;
use App\Bus\CommandScope;
use App\Bus\Contracts\Command;
use App\Bus\MiddlewareDeclaration;
use App\Bus\Values\TrustedChild;
use App\Bus\Values\TrustedChildEdge;
use App\CommandMiddleware\AnnounceUnavailableStart;
use App\CommandMiddleware\AskRawBytes;
use App\CommandMiddleware\CommitHeldStartRefusals;
use App\CommandMiddleware\GuardTickOrigin;
use App\CommandMiddleware\SaveStartReceipt;
use App\Connections\Integrations\Commands\StartGithubCliConnect\StartGithubCliConnectHandler;
use App\Hosts\Commands\AllowHostImages\AllowHostImagesCommand;
use App\Hosts\Commands\BuildHostDriverImage\BuildHostDriverImageCommand;
use App\Hosts\Commands\ClaimHostInstructions\ClaimHostInstructionsHandler;
use App\Hosts\Commands\InstructHostUpgrade\InstructHostUpgradeCommand;
use App\Hosts\Commands\OpenHostProcess\OpenHostProcessCommand;
use App\Hosts\Commands\RecordDriverImageAnswer\RecordDriverImageAnswerHandler;
use App\Hosts\Commands\ReserveHostDriverImages\ReserveHostDriverImagesCommand;
use App\Hosts\Commands\RunLimited\RunLimitedCommand;
use App\Hosts\Commands\StopHostProcess\StopHostProcessCommand;
use App\Hosts\Commands\UpgradeHost\UpgradeHostHandler;
use App\Hosts\Commands\UpgradeIdleHost\UpgradeIdleHostCommand;
use App\Problems\Commands\ChangeProblem\ChangeProblemHandler;
use App\Problems\Commands\FixProblem\FixProblemHandler;
use App\Sessions\Commands\RecordStopConditionResults\RecordStopConditionResultsCommand;
use App\Sessions\Commands\RunStopConditions\RunStopConditionsHandler;
use App\Sessions\Commands\SettleStopCheck\SettleStopCheckHandler;
use App\Support\Exports;
use App\Support\ProjectCode;

/**
 * Core's own commands and middleware, read at start-up beside the domains'.
 */
final class CoreCommands
{
    /**
     * @return list<class-string<Command<mixed>>>
     */
    public static function commands(): array
    {
        // Each subject keeps its commands in its own Commands folder, one or two levels down (app/Agents/Drivers).
        return [
            ...ProjectCode::in(__DIR__.'/*/Commands/*', Command::class),
            ...ProjectCode::in(__DIR__.'/*/*/Commands/*', Command::class),
        ];
    }

    /**
     * @return list<MiddlewareDeclaration>
     */
    public static function middleware(): array
    {
        return [
            MiddlewareDeclaration::around(CommitHeldStartRefusals::class, CommandScope::all()),
            MiddlewareDeclaration::around(SaveStartReceipt::class, CommandScope::command(StartAgentCommand::class)),
            MiddlewareDeclaration::around(AskRawBytes::class, CommandScope::command(OpenHostProcessCommand::class)),
            MiddlewareDeclaration::around(AskRawBytes::class, CommandScope::command(RecordOwnTerminalCommand::class)),
            ...self::startRefusalAnnouncements(),
            MiddlewareDeclaration::inside(GuardTickOrigin::class, CommandScope::all()),
        ];
    }

    /**
     * Around each start command's transaction, a start no account can run is announced to its owner.
     *
     * @return list<MiddlewareDeclaration>
     */
    private static function startRefusalAnnouncements(): array
    {
        return array_map(
            fn (string $start) => MiddlewareDeclaration::around(
                AnnounceUnavailableStart::class,
                CommandScope::command($start),
            ),
            [StartAgentCommand::class, OpenAgentRuntimeCommand::class, ContinueStartCommand::class],
        );
    }

    /**
     * The audited pairs whose child runs from a trusted entry as the journal itself: each producer method, its child
     * command and the entry, with the reason it was audited.
     *
     * @return list<TrustedChildEdge>
     */
    public static function trustedChildren(): array
    {
        $headlessStarts = new TrustedChild(CommandEntry::HostControl, 'headless starts');
        $hostImages = new TrustedChild(CommandEntry::HostControl, 'host images');
        $stopConditions = new TrustedChild(CommandEntry::HostControl, 'stop conditions');
        $problemUpgrades = new TrustedChild(CommandEntry::HostControl, 'problem host upgrade');

        return [
            self::edge(CheckDriverBuildHandler::class, OpenHostProcessCommand::class, $headlessStarts),
            self::edge(
                CancelAccountStartsHandler::class,
                StopHostProcessCommand::class,
                new TrustedChild(CommandEntry::DriverWorker, 'account drains'),
            ),
            self::edge(ProbeClaimedStartHandler::class, OpenHostProcessCommand::class, $headlessStarts),
            self::edge(
                UpgradeHostHandler::class,
                StopHostProcessCommand::class,
                new TrustedChild(CommandEntry::DriverWorker, 'host upgrades'),
            ),
            self::edge(
                UpgradeHostHandler::class,
                InstructHostUpgradeCommand::class,
                new TrustedChild(CommandEntry::HostControl, 'host upgrades'),
            ),
            self::edge(RunStopConditionsHandler::class, RunLimitedCommand::class, $stopConditions),
            self::edge(
                StartGithubCliConnectHandler::class,
                RunLimitedCommand::class,
                new TrustedChild(CommandEntry::HostControl, 'the GitHub CLI connection'),
            ),
            self::edge(OpenHeadlessTurnHandler::class, OpenHostProcessCommand::class, $headlessStarts),
            self::edge(
                RecordDriverImageAnswerHandler::class,
                AllowHostImagesCommand::class,
                new TrustedChild(CommandEntry::HostControl, 'host driver images'),
            ),
            self::edge(SettleStopCheckHandler::class, RecordStopConditionResultsCommand::class, $stopConditions),
            self::edge(OpenJournalStartHandler::class, ProbeClaimedStartCommand::class, $headlessStarts),
            self::edge(ClaimHostInstructionsHandler::class, ReserveHostDriverImagesCommand::class, $hostImages),
            self::edge(ClaimHostInstructionsHandler::class, BuildHostDriverImageCommand::class, $hostImages),
            self::edge(ClaimHostInstructionsHandler::class, AllowHostImagesCommand::class, $hostImages),
            self::edge(FixProblemHandler::class, UpgradeIdleHostCommand::class, $problemUpgrades),
            self::edge(ChangeProblemHandler::class, UpgradeIdleHostCommand::class, $problemUpgrades),
        ];
    }

    /**
     * The edge from a handler's handle method to its child.
     *
     * @param  class-string  $handler
     * @param  class-string<Command<mixed>>  $child
     */
    private static function edge(string $handler, string $child, TrustedChild $trusted): TrustedChildEdge
    {
        return new TrustedChildEdge("{$handler}::handle", $child, $trusted);
    }

    /**
     * Core as an owner of commands: every core command and class may be used by the domains.
     */
    public static function owner(): CommandOwner
    {
        return new CommandOwner(
            name: CommandOwner::CORE,
            namespace: __NAMESPACE__,
            domainClass: CommandOwner::CORE,
            commands: self::commands(),
            middleware: self::middleware(),
            requires: [],
            exports: Exports::everythingIn(__NAMESPACE__),
        );
    }
}
