<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Layouts;

use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Skills\Models\Skill;
use Domain\Skills\SkillsStore;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every skill, newest number first: the list every skill page shows.
 *
 * @extends ListPageLayout<Skill>
 */
abstract class SkillsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(SkillsStore::class)]
    public SkillsStore $skills;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'skills/Index';
    }

    /**
     * The heading of the skills page.
     */
    final protected function title(): string
    {
        return 'Skills';
    }

    final protected function query(): Builder
    {
        return $this->skills->listQuery();
    }

    /**
     * The notice shown while there are no skills.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Skills, 'No skills yet', 'A skill tells an agent how to do one kind of work.');
    }

    final protected function listHref(): string
    {
        return route('skills.index');
    }
}
