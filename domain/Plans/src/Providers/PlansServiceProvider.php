<?php

declare(strict_types=1);

namespace Domain\Plans\Providers;

use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\ReadEntitlement;
use App\Domains\ScriptClassRegistry;
use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Contracts\RecordHolderLabel;
use App\Records\Contracts\ChangeFeed;
use App\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use App\Support\ProjectCode;
use App\Support\Time\Contracts\VerificationTiming;
use Domain\Plans\Contracts\PlanRepository as PlanResolverContract;
use Domain\Plans\Events\PlanCancelled;
use Domain\Plans\Events\PlanFinished;
use Domain\Plans\Events\PlanReviewRequested;
use Domain\Plans\Events\PlanStarted;
use Domain\Plans\Exceptions\PlanMissing;
use Domain\Plans\Exceptions\StartRefused;
use Domain\Plans\Http\Layouts\Plans\PlanShowPageLayout;
use Domain\Plans\Http\Pages\Plans\PlanGraphPage;
use Domain\Plans\Http\Pages\Plans\PlanTasksPage;
use Domain\Plans\Http\Support\PlanOfTask;
use Domain\Plans\Models\Plan;
use Domain\Plans\Policies\PlanPolicy;
use Domain\Plans\Repositories\PlanRepository;
use Domain\Plans\Support\PhaseTiming;
use Domain\Plans\Support\PlanChangeSource;
use Domain\Plans\Support\PlanSummaryProvider;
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
        $this->app->scoped(PlanResolverContract::class, PlanRepository::class);
        $this->app->scoped(VerificationTiming::class, PhaseTiming::class);
        $this->app->bind(RecordHolderLabel::class, PlanOfTask::class);
    }

    public function boot(
        ScriptClassRegistry $scriptClasses,
        ChildPageRegistry $children,
        ExceptionHandler $exceptions,
        ReadEntitlementRegistry $reads,
        RecordSummaryRegistryContract $summaries,
        ChangeFeed $changes,
    ): void {
        $scriptClasses->register(
            PlanCancelled::class,
            PlanFinished::class,
            PlanReviewRequested::class,
            PlanStarted::class,
        );

        $changes->register(PlanChangeSource::class);

        $summaries->register(Plan::linkType(), PlanSummaryProvider::class);
        $this->declareReads($reads);

        $this->registerExceptionResponses($exceptions);

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
        $this->commands(ProjectCode::consoleCommandsBeside(__DIR__));
        $this->registerChildPages($children);
    }

    private function declareReads(ReadEntitlementRegistry $reads): void
    {
        $grant = ReadEntitlement::grant(PlanPolicy::class);

        $reads->declare('plans_read', $grant);
        $reads->declare('plans_list', $grant);
        $reads->declare('plans_assigned', $grant);
        $reads->declare('phases_read', $grant);
    }

    private function registerChildPages(ChildPageRegistry $children): void
    {
        $children->add(PlanShowPageLayout::class, PlanTasksPage::class);
        $children->add(PlanShowPageLayout::class, PlanGraphPage::class);
    }

    private function registerExceptionResponses(ExceptionHandler $exceptions): void
    {
        // A missing plan is not found; a refused start is a form error on the start button.
        if ($this->isHandler($exceptions)) {
            $exceptions->map(
                PlanMissing::class,
                fn (PlanMissing $missingPlan) => new NotFoundHttpException(previous: $missingPlan),
            );

            $exceptions->renderable(fn (StartRefused $refused) => $this->app->make(Redirector::class)
                ->back(303)
                ->withErrors(['start' => $refused->getMessage()]));
        }
    }

    /** @phpstan-assert-if-true Handler $exceptions */
    private function isHandler(ExceptionHandler $exceptions): bool
    {
        return $exceptions instanceof Handler;
    }
}
