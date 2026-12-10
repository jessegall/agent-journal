<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Layouts;

use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Rules\Models\Rule;
use Domain\Rules\RulesStore;
use Illuminate\Database\Eloquent\Builder;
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
     * The notice shown while there are no rules.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Rules, 'No rules yet', 'A rule holds for every agent once it is active.');
    }

    /**
     * The primary action: a new rule.
     */
    final protected function actions(): PageActionSetData
    {
        $create = PageActionData::dialog('New rule', 'rules.create');

        return new PageActionSetData($create, [], [], '');
    }

    /**
     * The dialog of a new rule.
     */
    final protected function creationForms(): array
    {
        $fields = [
            new CreationFieldData('text', 'Rule', CreationFieldType::Multiline, 'What every agent must keep to'),
        ];

        $form = CreationFormData::of('rules.create', 'New rule', $fields, 'Create rule', route('rules.store'));

        return [$form];
    }

    final protected function listHref(): string
    {
        return route('rules.index');
    }
}
