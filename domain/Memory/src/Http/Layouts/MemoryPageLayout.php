<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Models\Memory;
use Override;

/**
 * Every memory, newest number first: the list every memory page shows.
 *
 * @extends ListPageLayout<Memory>
 */
abstract class MemoryPageLayout extends ListPageLayout
{
    /**
     * The weight a memory made on the page starts with.
     */
    private const int NEW_MEMORY_WEIGHT = 5;

    #[Override]
    final public function title(): string
    {
        return __('memory.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Memory::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Bulb,
            'title' => __('memory.empty_notice.title'),
            'text' => __('memory.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('memory.actions.label'), 'memories.create');

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::markdown('text', __('memory.creation_forms.label'), __('memory.creation_forms.placeholder')),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateMemoryCommand::class, ['weight' => self::NEW_MEMORY_WEIGHT]);
        $form = CreationFormData::of('memories.create', __('memory.creation_forms.title'), $fields, __('memory.creation_forms.submit'), $address);

        return [
            $form,
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('memories.index');
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('memory.landing.way_line');
    }
}
