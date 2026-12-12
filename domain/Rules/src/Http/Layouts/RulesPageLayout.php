<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Models\Rule;
use Override;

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
    #[Override]
    final public function component(): string
    {
        return 'rules/Index';
    }

    /**
     * The heading of the rules page.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Rules';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Rule::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no rules.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Lines,
            'title' => 'No rules yet',
            'text' => 'A rule is something all your agents keep to.',
        ]);
    }

    /**
     * The primary action: a new rule.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New rule', 'rules.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new rule.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::multiline('text', 'Rule', 'What every agent must keep to'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateRuleCommand::class);
        $form = CreationFormData::of('rules.create', 'New rule', $fields, 'Create rule', $address);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('rules.index');
    }
}
