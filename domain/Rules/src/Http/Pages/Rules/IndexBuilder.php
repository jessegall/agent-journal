<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages\Rules;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Reads\PageFormRequests;
use App\Settings\Enums\ActionMethod;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;
use Domain\Rules\Contracts\RuleResolver;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Http\Pages\Rules\Index as RulesPageData;
use Domain\Rules\Http\Requests\RulesRequest;
use Domain\Rules\Values\RuleList;
use Domain\Rules\Values\RuleView;
use Illuminate\Http\Request;

/**
 * The rules window, on Home and on its own page, declared as a layout: the search, one page of rules beside the
 * selected rule's reader with its review, and the pager. Every link changes only its own keys of the window's query.
 */
final readonly class IndexBuilder extends Page implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private RuleResolver $records,
    ) {}

    public function build(SurfaceContext $context): RulesPageData
    {
        $visit = $context->visit();

        return RulesPageData::build()->shown($this->content($visit))->finish();
    }

    private function content(Request $visit): LayoutTree
    {
        $input = $this->requests->forVisit(RulesRequest::class, $visit);

        $filters = $input->filters();
        $page = $this->records->list($filters->toDomain());
        $selected = $filters->onPage($page->page)->rule;

        return LayoutTree::build()
            ->root(
                LayoutBox::build()
                    ->key('rules')
                    ->style(BoxStyle::Stack)
                    ->children(
                        LayoutBox::build()
                            ->key('top')
                            ->style(BoxStyle::Header)
                            ->children(
                                LayoutText::build()
                                    ->key('title')
                                    ->text("Rules ({$page->total})")
                                    ->style(TextStyle::Heading)
                                    ->finish(),
                                LayoutField::build()
                                    ->key('search')
                                    ->label('Search rules')
                                    ->field(
                                        LayoutFieldData::build()
                                            ->name('q')
                                            ->value($filters->search)
                                            ->clears(['page', 'rule'])
                                            ->finish(),
                                    )
                                    ->finish(),
                            )
                            ->finish(),
                        LayoutBox::build()
                            ->key('split')
                            ->style(BoxStyle::Split)
                            ->children(
                                $this->listOf($page, is_string($selected) ? $selected : '', $filters->search),
                                $this->readerOf($page),
                            )
                            ->finish(),
                    )
                    ->finish(),
            )
            ->finish();
    }

    /**
     * The page of rules; an empty one says why: no rule exists yet, or the search matches none, which it offers to
     * clear. Neither is a failure, so neither offers Retry, and the search stays above it.
     */
    private function listOf(RuleList $page, string $selected, string $search): Component
    {
        if ($page->rules === [] && trim($search) === '') {
            return LayoutNotice::build()
                ->key('list')
                ->style(NoticeStyle::Empty)
                ->title('No rules yet.')
                ->finish();
        }

        if ($page->rules === []) {
            return LayoutBox::build()
                ->key('list')
                ->style(BoxStyle::Stack)
                ->children(
                    LayoutNotice::build()
                        ->key('notice')
                        ->style(NoticeStyle::Empty)
                        ->title("No rules match \"{$search}\".")
                        ->finish(),
                    LayoutAction::build()
                        ->key('clear')
                        ->label('Clear search')
                        ->action(
                            LayoutActionData::build()->query(['q' => '', 'page' => '', 'rule' => ''])->finish(),
                        )
                        ->finish(),
                )
                ->finish();
        }

        $isAwaitingReview = array_any($page->rules, fn (RuleView $rule) => $rule->status === RuleStatus::Proposed);

        $rows = array_map(
            fn (RuleView $rule) => LayoutRowData::build()
                ->key($rule->id)
                ->label($rule->text)
                ->value("{$rule->number} · {$rule->status->label()}")
                ->query(['rule' => $rule->id])
                ->isCurrent($rule->id === $selected)
                ->finish(),
            $page->rules,
        );

        $review = $isAwaitingReview
            ? []
            : [LayoutText::build()
                ->key('review')
                ->text('No rules awaiting review')
                ->style(TextStyle::Muted)
                ->finish()];

        return LayoutBox::build()
            ->key('list')
            ->style(BoxStyle::Stack)
            ->children(
                ...$review,
                ...[
                    LayoutCollection::build()->key('rows')->style(CollectionStyle::List)->rows($rows)->finish(),
                    $this->pagerOf($page),
                ],
            )
            ->finish();
    }

    private function pagerOf(RuleList $page): Component
    {
        $controls = [LayoutText::build()
            ->key('page')
            ->text("Page {$page->page} of {$page->lastPage}")
            ->style(TextStyle::Muted)
            ->finish()];

        if ($page->page > 1) {
            $controls[] = LayoutAction::build()
                ->key('previous')
                ->label('Previous')
                ->action(LayoutActionData::build()->query(['page' => (string) ($page->page - 1)])->finish())
                ->finish();
        }

        if ($page->page < $page->lastPage) {
            $controls[] = LayoutAction::build()
                ->key('next')
                ->label('Next')
                ->action(LayoutActionData::build()->query(['page' => (string) ($page->page + 1)])->finish())
                ->finish();
        }

        return LayoutBox::build()->key('pager')->style(BoxStyle::Row)->children(...$controls)->finish();
    }

    private function readerOf(RuleList $page): Component
    {
        $rule = $page->selection();

        if ($rule->isEmpty()) {
            if ($page->isSelectionMissing) {
                return LayoutNotice::build()
                    ->key('reader')
                    ->style(NoticeStyle::Empty)
                    ->title('This rule does not exist.')
                    ->finish();
            }

            return LayoutNotice::build()
                ->key('reader')
                ->style(NoticeStyle::Empty)
                ->title('Choose a rule to read it.')
                ->finish();
        }

        $shown = $rule->get();

        $parts = [
            LayoutBox::build()
                ->key('meta')
                ->style(BoxStyle::Row)
                ->children(
                    LayoutText::build()
                        ->key('title')
                        ->text("Rule {$shown->number}")
                        ->style(TextStyle::Heading)
                        ->finish(),
                    LayoutText::build()
                        ->asBadge()
                        ->key('state')
                        ->text($shown->status->label())
                        ->tone($shown->status->tone())
                        ->finish(),
                )
                ->finish(),
            LayoutText::build()->key('text')->text($shown->text)->style(TextStyle::Paragraph)->finish(),
        ];

        if ($shown->canReview) {
            $parts[] = $this->reviewOf($shown);
        }

        return LayoutBox::build()->key('reader')->style(BoxStyle::Section)->children(...$parts)->finish();
    }

    /**
     * Approve and deny, each its own form on the rule's registered PATCH route; the server decides at write time
     * whether the rule may still be reviewed, and a rule settled meanwhile comes back as a refusal in place.
     */
    private function reviewOf(RuleView $rule): Component
    {
        $review = fn (string $key, string $route, string $label, ActionStyle $style) => LayoutForm::build()
            ->key($key)
            ->form(
                LayoutFormData::build()
                    ->method(ActionMethod::Patch)
                    ->href(route($route, ['rule' => $rule->number], false))
                    ->finish(),
            )
            ->style(FormStyle::Inline)
            ->children(
                LayoutAction::build()
                    ->key('send')
                    ->label($label)
                    ->action(LayoutActionData::build()->submits(true)->finish())
                    ->style($style)
                    ->finish(),
            )
            ->finish();

        return LayoutBox::build()
            ->key('review')
            ->style(BoxStyle::Row)
            ->children(
                $review('deny', 'rules.deny', 'Deny', ActionStyle::Bordered),
                $review('approve', 'rules.approve', 'Approve', ActionStyle::Primary),
            )
            ->finish();
    }
}
