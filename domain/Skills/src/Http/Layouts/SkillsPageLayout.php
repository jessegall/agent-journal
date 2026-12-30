<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\Dialog;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Publishing\PublicationReviewDialog;
use Domain\Skills\Commands\DraftSkill\DraftSkillCommand;
use Domain\Skills\Models\Skill;
use Override;

/**
 * Every skill, newest number first: the list every skill page shows.
 *
 * @extends ListPageLayout<Skill>
 */
#[Dialog(PublicationReviewDialog::class)]
abstract class SkillsPageLayout extends ListPageLayout
{
    use HasPublicationReview;

    #[Override]
    final public function title(): string
    {
        return __('skills.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Skill::reachableQuery()->written()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Book, __('skills.empty_notice.title'), __('skills.empty_notice.text'));
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::post(
            __('skills.actions.label'),
            ReaderActionAddress::withoutRecord(DraftSkillCommand::class, ReaderActionAddress::QUIET),
        );

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('skills.index');
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('skills.landing.way_line');
    }

    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
