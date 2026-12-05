<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Contracts\ShellAdmission as ShellAdmissionContract;
use App\Access\Dtos\PolicyDefinition;
use App\Access\ShellAdmission;
use App\Access\System\SystemEntryPolicies;
use App\Agents\Enums\AccessType;
use App\Bus\Classification\CommandClassifier;
use App\Bus\Contracts\CommandClassifier as CommandClassifierContract;
use App\Bus\Contracts\ResultReceipts as ResultReceiptsContract;
use App\Bus\FactCodecs;
use App\Console\Commands\ProcessReconcileCommand;
use App\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Processes\Contracts\ProcessRunRepository as ProcessRunResolverContract;
use App\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Processes\Contracts\StoredOutput as StoredOutputContract;
use App\Processes\ForegroundDeadline;
use App\Processes\OutputRecorder;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProgramClassifier;
use App\Processes\Queries\RunNotificationTargetQuery;
use App\Processes\ReceiptPublisher;
use App\Processes\Repositories\ProcessRunRepository;
use App\Processes\RequiredServices;
use App\Processes\ResultReceipts;
use App\Processes\ShellCommandParser;
use App\Processes\StoredOutput;
use App\Processes\Support\Reads\Contracts\OutputRecorder as OutputRecorderContract;
use App\Processes\Support\RunPresentationCodec;
use App\Processes\Watched\WatchedRunReport;
use App\Providers\Concerns\LoadsCoreRoutes;
use App\Shell\ActiveRules;
use App\Shell\Policies\ProcessAdministrationPolicy;
use App\Shell\ProgramClassifiers;
use App\Shell\ProjectRules;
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
        $this->app->bind(StoredOutputContract::class, StoredOutput::class);
        $this->bindShellAdmission();

        $this->bindProcessReads();

        $this->app->when(CommandClassifier::class)
            ->needs(ShellRuleRegistry::class)
            ->give(fn (Application $app): ShellRuleRegistry => $app->make(ActiveRules::class)->registry());

        $this->app->scoped(OutputRecorderContract::class, OutputRecorder::class);

        $this->app->scoped(ProgramClassifiers::class, fn () => new ProgramClassifiers([new ProgramClassifier()]));

    }

    public function boot(
        PolicyCatalogue $policies,
        NotificationTargetRegistryContract $notificationTargets,
        ForegroundDeadline $deadline,
        SystemEntryPolicies $systemEntries,
        FactCodecs $codecs,
    ): void {
        $codecs->register(RunPresentationCodec::class);
        // An out-of-range foreground setting stops the journal at start, before any admission snapshots it.
        $deadline->seconds();
        $notificationTargets->register(RunNotificationTargetQuery::KEY, RunNotificationTargetQuery::class);

        $this->registerProcessPolicies($policies, $systemEntries);

        RequiredServices::assertBound($this->app);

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
        $this->app->scoped(ProjectRules::class);
        $this->app->scoped(ActiveRules::class);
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
        $this->app->scoped(ResultReceiptsContract::class, ResultReceipts::class);
        $this->app->scoped(ProcessRunResolverContract::class, ProcessRunRepository::class);
    }

    private function registerProcessPolicies(PolicyCatalogue $policies, SystemEntryPolicies $entries): void
    {
        $policies->register('Core', new PolicyDefinition(
            ProcessPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit, AccessType::Execute, AccessType::Test],
        ));

        $policies->register('Core', new PolicyDefinition(
            ProcessAdministrationPolicy::class,
            [AccessType::Create, AccessType::Edit, AccessType::Test],
        ));

        $entries->allow(WatchedRunReport::ENTRY, ProcessPolicy::class);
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
