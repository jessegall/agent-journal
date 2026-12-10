<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Rules\Models\Rule;
use Domain\Rules\RulesStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every rule, newest number first: the list every rule page shows.
 *
 * @extends ListPageLayout<Rule>
 */
abstract class RulesPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(RulesStore::class)]
    public RulesStore $rules;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'rules/Index';
    }

    /**
     * The heading of the rules page.
     */
    final protected function title(): string
    {
        return 'Rules';
    }

    final protected function query(): Builder
    {
        return $this->rules->listQuery();
    }

    /**
     * Makes the list item for a rule.
     *
     * @param  Rule  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('rules.show', $record->id);
        $label = "#{$record->number} {$record->text}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Rules);
    }

    /**
     * The notice shown while there are no rules.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Rules, 'No rules yet', 'A rule holds for every agent once it is active.');
    }

    final protected function listHref(): string
    {
        return route('rules.index');
    }
}
