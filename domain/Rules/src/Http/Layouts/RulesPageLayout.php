<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Layouts;

use App\Engine\Pages\Data\ListPageItemData;
use App\Engine\Pages\Data\PageNoticeData;
use App\Engine\Pages\Enums\Icon;
use App\Engine\Pages\ListPageLayout;
use Domain\Rules\Models\Rule;
use Domain\Rules\RulesDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every rule, newest number first: the list every rule page shows.
 *
 * @extends ListPageLayout<Rule>
 */
abstract class RulesPageLayout extends ListPageLayout
{
    public function __construct(protected readonly RulesDomain $rules) {}

    final protected function component(): string
    {
        return 'rules/Index';
    }

    final protected function title(): string
    {
        return 'Rules';
    }

    final protected function query(): Builder
    {
        return $this->rules->listQuery();
    }

    /**
     * @param  Rule  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('rules.show', $record->id);
        $label = "#{$record->number} {$record->text}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Rules);
    }

    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Rules, 'No rules yet', 'A rule holds for every agent once it is active.');
    }

    final protected function listHref(): string
    {
        return route('rules.index');
    }
}
