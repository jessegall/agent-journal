<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Resolvers;

use App\Declarations\SlotContext;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Navigation\Contracts\SectionResolver;
use App\Sessions\Contracts\SessionResolver;
use App\Support\AssignmentData;
use Domain\Plans\Contracts\PlanResolver;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Enums\PlanStateGroup;
use Domain\Plans\Http\Pages\Plans\Partials\WaitingPlans;
use Domain\Plans\Values\PlanFilters;

/**
 * The plans waiting for review, in Chat's dock, as a read-only list layout: each plan's number and title, its state,
 * who holds it and how far its tasks are, opening its own page; with none waiting the section holds nothing and takes
 * no space.
 */
final readonly class WaitingPlansSection implements SectionResolver
{
    public function __construct(
        private SessionResolver $sessions,
        private PlanResolver $records,
    ) {}

    public function read(SlotContext $context): WaitingPlans
    {
        $this->sessions->requireActive((string) $context->id);
        $filters = new PlanFilters(states: PlanStateGroup::Waiting->states());
        $cards = array_map(PlanCardData::fromPlanCard(...), $this->records->list($filters)->cards);

        $root = LayoutBox::build()->key('waiting')->style(BoxStyle::Stack);

        if ($cards !== []) {
            $root->children(
                LayoutCollection::build()
                    ->key('plans')
                    ->style(CollectionStyle::List)
                    ->rows(
                        array_map(fn (
                            PlanCardData $card,
                        ) => LayoutRowData::build()
                            ->key($card->id)
                            ->label("plan {$card->number} · {$card->title}")
                            ->value($card->status->value)
                            ->detail(
                                implode(' · ', array_filter([
                                    $card->holder instanceof AssignmentData ? "held by {$card->holder->name}" : null,
                                    "{$card->finishedTasks} of {$card->totalTasks} tasks",
                                ])),
                            )
                            ->href(route('plans.plan', ['plan' => $card->id], false))
                            ->finish(), $cards),
                    )
                    ->finish(),
            );
        }

        return WaitingPlans::from(['key' => 'waiting-plans', 'root' => $root->finish()]);
    }
}
