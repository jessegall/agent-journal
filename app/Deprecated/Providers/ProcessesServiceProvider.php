<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Bus\Classification\CommandClassifier;
use App\Deprecated\Bus\Contracts\CommandClassifier as CommandClassifierContract;
use App\Deprecated\Bus\Contracts\ResultReceiptGate as ResultReceiptsContract;
use App\Deprecated\Console\Commands\ProcessReconcileCommand;
use App\Deprecated\Notifications\Contracts\NotificationTargetRegistry as NotificationTargetRegistryContract;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunHandler;
use App\Deprecated\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Deprecated\Processes\ForegroundDeadline;
use App\Deprecated\Processes\ProgramClassifier;
use App\Deprecated\Processes\Queries\RunNotificationTargetQuery;
use App\Deprecated\Processes\RequiredServiceSet;
use App\Deprecated\Processes\ResultReceiptGate;
use App\Deprecated\Processes\ShellCommandParser;
use App\Deprecated\Providers\Concerns\LoadsCoreRoutes;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\ProgramClassifierRegistry;
use App\Deprecated\Shell\ProjectRuleStore;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Syntax\TreeParser;
use App\Deprecated\Support\Time\Contracts\VerificationTiming;
use App\Deprecated\Support\Time\OpenTiming;
use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Supplies the shell command parser the Hooks domain reads every shell command with, and registers the stable link
 * name of Processes' own model.
 *
 * @deprecated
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
            ->give(fn (Application $app): ShellRuleRegistry => $app->make(ProjectRuleStore::class)->registry());

        $this->app->scoped(
            ProgramClassifierRegistry::class,
            fn () => new ProgramClassifierRegistry([new ProgramClassifier()]),
        );
    }

    public function boot(
        NotificationTargetRegistryContract $notificationTargets,
        ForegroundDeadline $deadline,
    ): void {
        // An out-of-range foreground setting stops the journal at start, before any admission snapshots it.
        $deadline->seconds();
        $notificationTargets->register(RunNotificationTargetQuery::KEY, RunNotificationTargetQuery::class);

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
        $this->app->scoped(ProjectRuleStore::class);
        $this->app->scoped(ActiveRuleSet::class);

        // A Closure parameter is built by its type, so the binding names Closure, not the parameter.
        $this->app->when(RecordProcessRunHandler::class)
            ->needs(Closure::class)
            ->give(self::classifierResolver(...));
    }

    private function bindProcessReads(): void
    {
        $this->app->scoped(VerificationTiming::class, OpenTiming::class);
        $this->app->scoped(ResultReceiptsContract::class, ResultReceiptGate::class);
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
