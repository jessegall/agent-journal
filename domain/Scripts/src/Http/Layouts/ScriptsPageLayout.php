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
    /**
     * The page's Inertia component.
     */
    #[Override]
    final public function component(): string
    {
        return 'scripts/Index';
    }

    /**
     * The title of the scripts list.
     */
    #[Override]
    final protected function title(): string
    {
        return 'Scripts';
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Script::query()->newestFirst());
    }

    /**
     * The notice shown while there are no scripts.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Command,
            'title' => 'No scripts yet',
            'text' => 'Scripts change how your agents behave. A script reacts to what an agent does and tells it what to do next.',
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New script', 'scripts.create');

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('name', 'Name', 'What the script is called'),
            CreationFieldData::multiline('source', 'Script', 'What every agent runs'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateScriptCommand::class);
        $form = CreationFormData::of('scripts.create', 'New script', $fields, 'Create script', $address);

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
