<?php

declare(strict_types=1);

namespace Domain\Rules\Providers;

use App\Access\Contracts\ReadEntitlementRegistry;
use App\Access\Dtos\ReadEntitlement;
use App\Http\Pages\Profiles\Contracts\ProfileRuleSource;
use Domain\Rules\Contracts\RuleRepository as RuleResolverContract;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Exceptions\RuleNotProposed;
use Domain\Rules\Http\Support\ProfileRuleProvider;
use Domain\Rules\Models\Rule;
use Domain\Rules\Policies\RulePolicy;
use Domain\Rules\Repositories\RuleRepository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Routing\Redirector;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Registers the stable link names of Rules's own models.
 */
final class RulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RuleResolverContract::class, RuleRepository::class);
        $this->app->bind(ProfileRuleSource::class, ProfileRuleProvider::class);
    }

    public function boot(ExceptionHandler $exceptions, ReadEntitlementRegistry $reads): void
    {
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');

        $readGrant = ReadEntitlement::grant(RulePolicy::class);

        $reads->declare('rules_read', $readGrant);
        $reads->declare('rules_list', $readGrant);

        // A missing rule is not found; a rule no longer proposed is a review error on the review buttons.
        if ($this->isHandler($exceptions)) {
            $exceptions->map(
                RuleMissing::class,
                fn (RuleMissing $missingRule) => new NotFoundHttpException(previous: $missingRule),
            );

            $exceptions->renderable(
                fn (RuleNotProposed $settled) => $this->app->make(Redirector::class)->back(303)->withErrors(
                    ['review' => $settled->getMessage()],
                ),
            );
        }

    }

    /** @phpstan-assert-if-true Handler $exceptions */
    private function isHandler(ExceptionHandler $exceptions): bool
    {
        return $exceptions instanceof Handler;
    }
}
