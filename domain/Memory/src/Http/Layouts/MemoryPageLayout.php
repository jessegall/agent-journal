<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The memories the viewer may see, newest number first: the list every memory page shows.
 *
 * @extends ListPageLayout<Memory>
 */
abstract class MemoryPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Override]
    final public function title(): string
    {
        return __('memory.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Memory::query()->visibleTo($this->current->actor())->newestNumberFirst());
    }

    #[Override]
    final protected function statusType(): Option
    {
        return new Some(MemoryStatus::class);
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Bulb, __('memory.empty_notice.title'), __('memory.empty_notice.text'));
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('memories.index');
    }

    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
