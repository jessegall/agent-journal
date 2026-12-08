<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Models\Support\JournalBuilder;
use App\Shell\Data\RuleScope;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;

/**
 * The scopes of ClassificationRuleResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ClassificationRuleResolverScopes
{
    public const Closure ACTIVE = self::scopeActive(...);

    public const Closure WITH_ACTIVE_REVISION = self::scopeWithActiveRevision(...);

    public const Closure WITH_PROJECT = self::scopeWithProject(...);

    public const Closure OF_RULE = self::scopeOfRule(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeActive(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->active());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithActiveRevision(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withActiveRevision());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withProject());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRule(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RuleScope $scope, string $ruleId) => $query->ofRule($scope, $ruleId), $input->scope, $input->ruleId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossProjects(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }
}
