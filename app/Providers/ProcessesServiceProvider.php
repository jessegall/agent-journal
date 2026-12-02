<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ShellAdmission as ShellAdmissionContract;
use App\Access\Data\PolicyDefinition;
use App\Access\ShellAdmission;
use App\Access\SystemEntryPolicies;
use App\Agents\Enums\AccessType;
use App\Bus\Contracts\CommandClassifier as CommandClassifierContract;
use App\Bus\Contracts\ResultReceipts as ResultReceiptsContract;
use App\Bus\JournalRoutes;
use App\CommandRules\ActiveRules;
use App\CommandRules\CommandRuleRegistry;
use App\CommandRules\Policies\ProcessAdministrationPolicy;
use App\CommandRules\ProgramClassifiers;
use App\CommandRules\ProjectRules;
use App\Console\Commands\CommandTypeCancelCommand;
use App\Console\Commands\CommandTypeImportCommand;
use App\Console\Commands\CommandTypeListCommand;
use App\Console\Commands\CommandTypeProposeCommand;
use App\Console\Commands\CommandTypeReviseCommand;
use App\Console\Commands\CommandTypeShowCommand;
use App\Console\Commands\ExplainCommandTypeCommand;
use App\Console\Commands\OutputReadCommand;
use App\Console\Commands\ProcessExportCommand;
use App\Console\Commands\ProcessReconcileCommand;
use App\Console\Commands\ProcessShowCommand;
use App\Console\Commands\ReaderProposeCommand;
use App\Console\Commands\ReaderProveCommand;
use App\Console\Commands\ReaderSampleRunCommand;
use App\Console\Commands\RunProcessCommand;
use App\Notifications\Contracts\NotificationTargets;
use App\Processes\Contracts\ProcessRunLookup as ProcessRunResolverContract;
use App\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Processes\Contracts\StoredOutput as StoredOutputContract;
use App\Processes\ForegroundDeadline;
use App\Processes\Lookups\RunNotificationTarget;
use App\Processes\OutputRecorder;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessRunLookup;
use App\Processes\ReceiptPublisher;
use App\Processes\RequiredServices;
use App\Processes\ResultReceipts;
use App\Processes\ShellCommandParser;
use App\Processes\StoredOutput;
use App\Processes\Watched\WatchedRunReport;
use App\Projects\Contracts\ServedEnvironment as ServedEnvironmentContract;
use App\Projects\ServedEnvironment;
use App\Reads\Contracts\OutputRecorder as OutputRecorderContract;
use App\Support\Classification\CommandClassifier;
use App\Support\Concerns\LoadsCoreRoutes;
use App\Support\Rules\ProgramClassifier;
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;
use App\Support\Time\OpenTiming;
use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Supplies the shell command parser the Hooks domain reads every shell command with, and registers the stable link
 * name of Processes' own model.
 */
final class ProcessesServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(StoredOutputContract::class, StoredOutput::class);
        $this->app->scoped(ShellCommandParserContract::class, ShellCommandParser::class);
        $this->app->singleton(TreeParser::class);
        $this->app->scoped(CommandClassifierContract::class, CommandClassifier::class);
        $this->app->scoped(ServedEnvironment::class);
        $this->app->scoped(ServedEnvironmentContract::class, fn ($app) => $app->make(ServedEnvironment::class));
        $this->app->scoped(ProjectRules::class);
        $this->app->scoped(ActiveRules::class);
        $this->app->scoped(ShellAdmissionContract::class, ShellAdmission::class);

        // A Closure parameter is built by its type, so the binding names Closure, not the parameter.
        $this->app->when(ShellAdmission::class)
            ->needs(Closure::class)
            ->give(fn (Application $app) => fn () => $app->make(CommandClassifierContract::class));

        $this->app->scoped(VerificationTiming::class, OpenTiming::class);
        $this->app->scoped(ReceiptPublisher::class);
        $this->app->scoped(ResultReceiptsContract::class, ResultReceipts::class);
        $this->app->scoped(ProcessRunResolverContract::class, ProcessRunLookup::class);

        $this->app->when(CommandClassifier::class)
            ->needs(CommandRuleRegistry::class)
            ->give(fn (Application $app): CommandRuleRegistry => $app->make(ActiveRules::class)->registry());

        $this->app->scoped(OutputRecorderContract::class, OutputRecorder::class);

        $this->app->singleton(
            JournalRoutes::class,
            fn (Application $app) => JournalRoutes::fromCommands($app->make(ConsoleKernel::class)->all()),
        );

        $this->app->scoped(ProgramClassifiers::class, fn (Application $app) => new ProgramClassifiers([
            new ProgramClassifier($app->make(JournalRoutes::class), $app->basePath('bin/journal')),
        ]));
    }

    public function boot(
        PolicyCatalogue $policies,
        NotificationTargets $notificationTargets,
        ForegroundDeadline $deadline,
        SystemEntryPolicies $systemEntries,
    ): void {
        // An out-of-range foreground setting stops the journal at start, before any admission snapshots it.
        $deadline->seconds();
        $notificationTargets->register(RunNotificationTarget::KEY, RunNotificationTarget::class);

        $policies->register('Core', new PolicyDefinition(
            ProcessPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Execute, AccessType::Test],
        ));

        $policies->register('Core', new PolicyDefinition(
            ProcessAdministrationPolicy::class,
            [AccessType::Create, AccessType::Edit, AccessType::Test],
        ));

        $systemEntries->allow(WatchedRunReport::ENTRY, ProcessPolicy::class);

        RequiredServices::check($this->app);

        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule->command('process:reconcile')->everyMinute(),
        );

        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule->command('process:catch-up-readers')->everyMinute(),
        );

        $this->loadCoreRoutes('processes/processes.php');

        $this->commands([
            ExplainCommandTypeCommand::class,
            CommandTypeImportCommand::class,
            CommandTypeListCommand::class,
            CommandTypeProposeCommand::class,
            CommandTypeReviseCommand::class,
            CommandTypeShowCommand::class,
            CommandTypeCancelCommand::class,
            RunProcessCommand::class,
            OutputReadCommand::class,
            ProcessShowCommand::class,
            ProcessExportCommand::class,
            ReaderProposeCommand::class,
            ReaderProveCommand::class,
            ProcessReconcileCommand::class,
            ReaderSampleRunCommand::class,
        ]);
    }
}
