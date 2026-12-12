<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Rules\Models\Rule;

/**
 * Every rule, newest number first: the list every rule page shows.
 *
 * @extends ListPageLayout<Rule>
 */
abstract class RulesPageLayout extends ListPageLayout
{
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

    final protected function query(): ListQuery
    {
        return new ListQuery(Rule::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no rules.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Lines,
            'title' => 'No rules yet',
            'text' => 'A rule holds for every agent once it is active.',
        ]);
    }

    /**
     * The primary action: a new rule.
     */
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New rule', 'rules.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new rule.
     */
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::from([
                'name' => 'text',
                'label' => 'Rule',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'What every agent must keep to',
            ]),
        ];

        $form = CreationFormData::of('rules.create', 'New rule', $fields, 'Create rule', route('rules.store'));

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('rules.index');
    }
}
