<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Resolvers;

use App\Records\Dtos\Support\RecordNumberSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use PhpOption\Option;

/**
 * The rule of this number; none when no rule has it.
 *
 * @extends AbstractResolver<Option<Rule>>
 */
final class NumberedRuleResolver extends AbstractResolver
{
    /**
     * @param  RuleResolver<Option<Rule>>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly RuleResolver $rule,

        // ----------[ Dependencies ]----------

        private readonly RecordNumberSelection $page,

    ) {}

    /**
     * The resolver of the rule of this number.
     */
    public static function withNumber(int $number): self
    {
        $selection = new RecordNumberSelection($number);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<Rule>
     */
    protected function resolveValue(): Option
    {
        return $this->rule->numberedInJournal($this->page->number)->resolve();
    }
}
