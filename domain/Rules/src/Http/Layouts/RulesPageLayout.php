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
     * The heading of the rules page.
     */
    #[Override]
    final public function title(): string
    {
        return __('rules.title');
    }

    /**
     * {@inheritDoc}
     */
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
            'title' => __('rules.empty_notice.title'),
            'text' => __('rules.empty_notice.text'),
        ]);
    }

    /**
     * The primary action: a new rule.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('rules.actions.label'), 'rules.create');

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new rule.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::multiline('text', __('rules.creation_forms.label'), __('rules.creation_forms.placeholder')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateRuleCommand::class);
        $form = CreationFormData::of('rules.create', __('rules.creation_forms.title'), $fields, __('rules.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('rules.index');
    }

    /**
     * What the card for the primary action says it does.
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('rules.landing.way_line');
    }
}
