<?php

declare(strict_types=1);

namespace Domain\Rules\Repositories;

use App\Actors\Contracts\CurrentActor;
use App\Support\NumberedPage;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Rules\Contracts\RuleRepository as RuleResolverContract;
use Domain\Rules\Data\RuleList;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Dtos\RuleDetail;
use Domain\Rules\Dtos\RuleListSelection;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Models\Rule;
use Domain\Rules\Resolvers\RuleResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\None;
use PhpOption\Option;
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
        #[Resolver]
        private RuleResolver $ruleResolver,
    ) {}

    /**
     * @return list<Rule>
     */
    public function all(): array
    {
        $rules = $this->ruleResolver->newestFirst()->many()->resolve();

        return array_values($rules->all());
    }

    public function list(RuleListSelection $filters): RuleList
    {
        $this->actors->actor();
        $statuses = self::statusesOf($filters);
        $total = $this->ruleResolver->countListed($filters->search, $statuses)->resolve();
        $size = min(max(1, $filters->perPage), NumberedPage::LARGEST_SIZE);
        $lastPage = max(1, (int) ceil($total / $size));
        $page = min(max(1, $filters->page), $lastPage);
        $selected = $this->selectedOf($filters);

        return RuleList::from([
            'rules' => $this->viewsOnPage($filters->search, $statuses, $page, $size),
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $total,
            'selected' => $selected->map(self::viewOf(...))->getOrElse(Optional::create()),
            'isSelectionMissing' => $filters->selectedRuleId !== null && $selected->isEmpty(),
        ]);
    }

    /**
     * @param  list<RuleStatus>  $statuses
     * @return list<RuleView>
     */
    private function viewsOnPage(string $search, array $statuses, int $page, int $size): array
    {
        $rules = $this->ruleResolver->listedPage($search, $statuses, $page, $size)->many()->resolve();

        return array_values($rules->map(self::viewOf(...))->all());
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

        $rule = $this->ruleResolver->optionalById($ruleId)->resolve();

        return $rule->map(self::viewOf(...));
    }

    public function isAwaitingReview(): bool
    {
        $this->actors->actor();

        return $this->ruleResolver->isAnyAwaitingReview()->resolve();
    }

    public function rule(string $ruleId): RuleDetail
    {
        $this->actors->actor();
        $rule = $this->ruleResolver->oneById($ruleId)->resolve();
        $replacedNumber = $this->replacedNumberOf($rule);

        return $rule->details($replacedNumber);
    }

    public function activeCount(): int
    {
        $this->actors->actor();

        return $this->ruleResolver->countActive()->resolve();
    }

    /**
     * The statuses the filters name: one, or none for every status.
     *
     * @return list<RuleStatus>
     */
    private static function statusesOf(RuleListSelection $filters): array
    {
        if ($filters->status === null) {
            return [];
        }

        return [$filters->status];
    }

    /**
     * The rule the filters select, none when they select none or it is gone.
     *
     * @return Option<Rule>
     */
    private function selectedOf(RuleListSelection $filters): Option
    {
        if ($filters->selectedRuleId === null) {
            return None::create();
        }

        return $this->ruleResolver->optionalById($filters->selectedRuleId)->resolve();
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

    /**
     * The number of the rule this one replaces, none when it replaces none or that rule is gone.
     */
    private function replacedNumberOf(Rule $rule): int|null
    {
        if ($rule->replaces_rule_id === null) {
            return null;
        }

        $replaced = $this->ruleResolver->optionalById($rule->replaces_rule_id)->resolve();

        return $replaced->map(static fn (Rule $replacedRule) => $replacedRule->number)->getOrElse(null);
    }
}
