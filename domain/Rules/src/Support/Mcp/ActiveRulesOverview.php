<?php

declare(strict_types=1);

namespace Domain\Rules\Support\Mcp;

use App\Mcp\Contracts\OverviewContribution;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\OverviewSection;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Support\Collection;

/**
 * The rules section of the caller's overview: how many rules hold, and the call that lists them.
 */
final readonly class ActiveRulesOverview implements OverviewContribution
{
    /**
     * @param  RuleResolver<Collection<int, Rule>>  $rules
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(RuleResolver::ACTIVE)]
        private RuleResolver $rules,

    ) {}

    public function section(): string
    {
        return 'rules';
    }

    public function read(): OverviewSection
    {
        return OverviewSection::from([
            'title' => 'Rules that hold',
            'counts' => ['active' => $this->rules->resolve()->count()],
            'nextAction' => new NextAction('rules_list', ['state' => 'active']),
        ]);
    }
}
