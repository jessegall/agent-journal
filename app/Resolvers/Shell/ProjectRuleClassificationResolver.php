<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Projects\Models\Project;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\Support\ProjectRuleSelection;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The project's classification of a rule; none before the rule was first approved there.
 *
 * @extends AbstractResolver<Option<ClassificationRule>>
 */
final class ProjectRuleClassificationResolver extends AbstractResolver
{
    /**
     * @param  ClassificationRuleResolver<Option<ClassificationRule>>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ClassificationRuleResolver::IN_PROJECT, ClassificationRuleResolver::OF_RULE)]
        private readonly ClassificationRuleResolver $rule,

    ) {}

    /**
     * The resolver of the project's classification of the rule.
     */
    public static function of(Project $project, ShellRule $rule): self
    {
        $selection = ProjectRuleSelection::of($project, $rule);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ClassificationRule>
     */
    protected function resolveValue(): Option
    {
        return $this->rule->resolve();
    }
}
