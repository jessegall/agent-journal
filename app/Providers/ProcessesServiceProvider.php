<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\GrantRegistry;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ShellAdmission as ShellAdmissionContract;
use App\Access\Dtos\PolicyDefinition;
use App\Access\ShellAdmission;
use App\Agents\Enums\AccessType;
use App\Bus\Classification\CommandClassifier;
use App\Bus\Contracts\CommandClassifier as CommandClassifierContract;
use App\Bus\Contracts\ResultReceiptGate as ResultReceiptsContract;
use App\Console\Commands\ProcessReconcileCommand;
use App\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Processes\ForegroundDeadline;
use App\Processes\OutputRecorder;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\Policies\ProcessRunPolicy;
use App\Processes\ProgramClassifier;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Processes\ReceiptPublisher;
use App\Processes\RequiredServiceSet;
use App\Processes\ResultReceiptGate;
use App\Processes\ShellCommandParser;
use App\Processes\Support\Reads\Contracts\OutputRecorder as OutputRecorderContract;
use App\Processes\Watched\WatchedRunReport;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Shell\ActiveRuleSet;
use App\Shell\Commands\ApproveProvenReader\ApproveProvenReaderCommand;
use App\Shell\Policies\RuleProposalPolicy;
use App\Shell\ProgramClassifierRegistry;
use App\Shell\ProjectRuleReader;
use App\Shell\ShellRuleRegistry;
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;
use App\Support\Time\OpenTiming;
use Closure;
use Illuminate\Console\Scheduling\Schedule;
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
        $this->bindShellAdmission();

        $this->bindProcessReads();

        $this->app->when(CommandClassifier::class)
            ->needs(ShellRuleRegistry::class)
            ->give(fn (Application $app): ShellRuleRegistry => $app->make(ActiveRuleSet::class)->registry());

        $this->app->scoped(OutputRecorderContract::class, OutputRecorder::class);

        $this->app->scoped(ProgramClassifierRegistry::class, fn () => new ProgramClassifierRegistry([new ProgramClassifier()]));

    }

    public function boot(
        PolicyCatalogue $policies,
        NotificationTargetRegistryContract $notificationTargets,
        ForegroundDeadline $deadline,
        GrantRegistry $systemEntries,
    ): void {
        // An out-of-range foreground setting stops the journal at start, before any admission snapshots it.
        $deadline->seconds();
        $notificationTargets->register(RunNotificationTargetQuery::KEY, RunNotificationTargetQuery::class);

        $this->registerProcessPolicies($policies, $systemEntries);

        RequiredServiceSet::assertBound($this->app);

        $this->scheduleProcessMaintenance();

        $this->loadCoreRoutes('processes/processes.php');

        $this->commands([ProcessReconcileCommand::class]);
    }

    /**
     * What resolves the command classifier when the shell admission first needs it.
     */
    private static function classifierResolver(Application $app): Closure
    {
        return fn () => $app->make(CommandClassifierContract::class);
    }

    private function bindShellAdmission(): void
    {
        $this->app->scoped(ShellCommandParserContract::class, ShellCommandParser::class);
        $this->app->singleton(TreeParser::class);
        $this->app->scoped(CommandClassifierContract::class, CommandClassifier::class);
        $this->app->scoped(ProjectRuleReader::class);
        $this->app->scoped(ActiveRuleSet::class);
        $this->app->scoped(ShellAdmissionContract::class, ShellAdmission::class);

        // A Closure parameter is built by its type, so the binding names Closure, not the parameter.
        $this->app->when(ShellAdmission::class)
            ->needs(Closure::class)
            ->give(self::classifierResolver(...));
    }

    private function bindProcessReads(): void
    {
        $this->app->scoped(VerificationTiming::class, OpenTiming::class);
        $this->app->scoped(ReceiptPublisher::class);
        $this->app->scoped(ResultReceiptsContract::class, ResultReceiptGate::class);
    }

    private function registerProcessPolicies(PolicyCatalogue $policies, GrantRegistry $entries): void
    {
        $policies->register('Core', new PolicyDefinition(
            ProcessPolicy::class,
            [
                ...ProcessPolicy::RUN_ACCESSES,
                AccessType::ConfigureProcesses,
                AccessType::AdministerProcesses,
                AccessType::VerifyRestoredOutput,
                AccessType::ChangeShellRequest,
            ],
        ));

        $policies->register('Core', new PolicyDefinition(ProcessRunPolicy::class, [
            AccessType::Edit,
            AccessType::Test,
        ]));

        $policies->register('Core', new PolicyDefinition(RuleProposalPolicy::class, [AccessType::Edit]));

        $entries->allowAccesses(WatchedRunReport::ENTRY, ProcessPolicy::class, ProcessPolicy::RUN_ACCESSES);
        $approval = [AccessType::AdministerProcesses];
        $entries->allowAccesses(ApproveProvenReaderCommand::APPROVAL_ENTRY, ProcessPolicy::class, $approval);
    }

    private function scheduleProcessMaintenance(): void
    {
        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule->command('process:reconcile')->everyMinute(),
        );

        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $schedule->command('process:catch-up-readers')->everyMinute(),
        );
    }
}
