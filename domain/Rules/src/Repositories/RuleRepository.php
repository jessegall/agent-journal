<?php

declare(strict_types=1);

namespace Domain\Rules\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Support\NumberedPage;
use Domain\Rules\Contracts\RuleRepository as RuleResolverContract;
use Domain\Rules\Data\RuleList;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Dtos\RuleDetails;
use Domain\Rules\Dtos\RuleFilters;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Models\Rule;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * The named reads of rules, newest first, for whoever acts in this request; every agent and the user read every rule.
 * all() is for Rules itself and hands out models; list() hands out RuleView values.
 */
#[Scoped]
final readonly class RuleRepository implements RuleResolverContract
{
    public function __construct(
        private CurrentActor $actors,
    ) {}

    /**
     * @return list<Rule>
     */
    public function all(): array
    {
        return array_values(
            Rule::query()->newestFirst()->get()->all(),
        );
    }

    public function list(RuleFilters $filters): RuleList
    {
        $matching = $this->matching($filters);
        $total = (clone $matching)->count();
        $size = min(max(1, $filters->perPage), NumberedPage::LARGEST_SIZE);
        $lastPage = max(1, (int) ceil($total / $size));
        $page = min(max(1, $filters->page), $lastPage);
        $rules = $matching->orderByDesc('id')->forPage($page, $size)->get();
        $selected = self::selectedOf($filters);

        return RuleList::from([
            'rules' => array_values($rules->map(self::viewOf(...))->all()),
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $total,
            'selected' => $selected->map(self::viewOf(...))->getOrElse(Optional::create()),
            'isSelectionMissing' => $filters->selectedRuleId !== null && $selected->isEmpty(),
        ]);
    }

    /**
     * @return Builder<Rule>
     */
    public function query(): Builder
    {
        $this->actors->actor();

        return Rule::query()->newestFirst();
    }

    /**
     * @return Option<RuleView>
     */
    public function view(string $ruleId): Option
    {
        $this->actors->actor();

        $rule = Rule::query()->find($ruleId);

        if ($rule === null) {
            return None::create();
        }

        return new Some(self::viewOf($rule));
    }

    public function isAwaitingReview(): bool
    {
        $this->actors->actor();

        return Rule::query()->awaitingReview()->exists();
    }

    public function rule(string $ruleId): RuleDetails
    {
        $this->actors->actor();
        $rule = Rule::query()->findOr($ruleId, RuleMissing::throwing()->withId($ruleId));
        $replaced = $this->replaced($rule);

        return $rule->details($replaced?->number);
    }

    public function activeCount(): int
    {
        $this->actors->actor();

        return Rule::query()->active()->count();
    }

    /**
     * @return Builder<Rule>
     */
    private function matching(RuleFilters $filters): Builder
    {
        $this->actors->actor();
        $matching = Rule::query()->matching($filters->search);

        if ($filters->status !== null) {
            $matching->where('status', $filters->status);
        }

        return $matching;
    }

    /**
     * The rule the filters select, none when they select none or it is gone.
     *
     * @return Option<Rule>
     */
    private static function selectedOf(RuleFilters $filters): Option
    {
        if ($filters->selectedRuleId === null) {
            return None::create();
        }

        $rule = Rule::query()->find($filters->selectedRuleId);

        return Option::fromValue($rule);
    }

    private static function viewOf(Rule $rule): RuleView
    {
        $ruleResource = $rule->asResource();

        return new RuleView(
            $ruleResource->id,
            $ruleResource->number,
            $ruleResource->text,
            $ruleResource->status,
            $rule->canBeReviewed(),
        );
    }

    private function replaced(Rule $rule): Rule|null
    {
        if ($rule->replaces_rule_id === null) {
            return null;
        }

        return Rule::query()->find($rule->replaces_rule_id);
    }
}
