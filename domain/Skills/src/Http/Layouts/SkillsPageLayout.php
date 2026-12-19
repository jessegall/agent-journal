<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\PublicationReviewData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Publishing\PublicationReviewResolver;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Support\SkillFormFactory;
use Inertia\OptionalProp;
use Override;

/**
 * Every skill, newest number first: the list every skill page shows.
 *
 * @extends ListPageLayout<Skill>
 */
abstract class SkillsPageLayout extends ListPageLayout
{
    use HasPublicationReview;

    /**
     * What each agent would get differently, read only when the review opens.
     */
    #[DataResolver(PublicationReviewResolver::class)]
    public OptionalProp|PublicationReviewData $review;

    #[Override]
    final public function title(): string
    {
        return __('skills.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Skill::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Book,
            'title' => __('skills.empty_notice.title'),
            'text' => __('skills.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('skills.actions.label'), DialogReferenceData::to(CreateSkillCommand::class));

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function dialogs(): array
    {
        return [$this->reviewDialog()];
    }

    #[Override]
    final protected function creationForms(): array
    {
        $address = ReaderActionAddress::withoutRecord(CreateSkillCommand::class);

        return [SkillFormFactory::create($address)];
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
}
