<?php

declare(strict_types=1);

namespace Domain\Plans\Providers;

use App\Access\Contracts\ReadEntitlements;
use App\Access\Values\ReadEntitlement;
use App\Records\Contracts\RecordHolderLabel;
use App\Records\Contracts\RecordSummaries;
use App\Support\ProjectCode;
use App\Time\Contracts\VerificationTiming;
use Domain\Plans\Contracts\PlanResolver as PlanResolverContract;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Exceptions\StartRefused;
use Domain\Plans\Models\Plan;
use Domain\Plans\Policies\PlanPolicy;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Plans\Support\PhaseTiming;
use Domain\Plans\Support\PlanOfTask;
use Domain\Plans\Support\PlanSummaries;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Routing\Redirector;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Registers the stable link names of Plans's own models and binds the plan reader and the plan cascades.
 */
final class PlansServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PlanResolverContract::class, PlanResolver::class);
        $this->app->scoped(VerificationTiming::class, PhaseTiming::class);
        $this->app->bind(RecordHolderLabel::class, PlanOfTask::class);
    }

    public function boot(
        ExceptionHandler $exceptions,
        ReadEntitlements $reads,
        RecordSummaries $summaries,
    ): void {
        $readGrant = ReadEntitlement::grant(PlanPolicy::class);

        $summaries->register(Plan::linkType(), PlanSummaries::class);
        $reads->declare('plans_read', $readGrant);
        $reads->declare('plans_list', $readGrant);
        $reads->declare('plans_assigned', $readGrant);
        $reads->declare('phases_read', $readGrant);

        // A missing plan is not found; a refused start is a form error on the start button.
        if ($exceptions instanceof Handler) {
            $exceptions->map(
                PlanMissing::class,
                fn (PlanMissing $missingPlan) => new NotFoundHttpException(previous: $missingPlan),
            );

            $exceptions->renderable(fn (StartRefused $refused) => $this->app->make(Redirector::class)
                ->back(303)
                ->withErrors(['start' => $refused->getMessage()]));
        }

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/agent.php');
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
        $this->commands(ProjectCode::consoleCommandsIn(dirname(__DIR__)));

    }
}
