<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Models\Script;
use Override;

/**
 * Every script, newest first: the list every script page shows.
 *
 * @extends ListPageLayout<Script>
 */
abstract class ScriptsPageLayout extends ListPageLayout
{
    #[Override]
    final protected function title(): string
    {
        return __('scripts.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Script::query()->newestFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Command,
            'title' => __('scripts.empty_notice.title'),
            'text' => __('scripts.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('scripts.actions.label'), 'scripts.create');

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('name', __('scripts.creation_forms.label.name'), __('scripts.creation_forms.placeholder.what_the_script')),
            CreationFieldData::multiline('source', __('scripts.creation_forms.label.script'), __('scripts.creation_forms.placeholder.what_every_agent')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateScriptCommand::class);
        $form = CreationFormData::of('scripts.create', __('scripts.creation_forms.title'), $fields, __('scripts.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('scripts.index');
    }
}
