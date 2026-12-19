<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Http\ProfileForm;
use Domain\Profiles\Models\Profile;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every profile, newest number first: the list every profile page shows.
 *
 * @extends ListPageLayout<Profile>
 */
abstract class ProfilesPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(InstructionComposer::class)]
    public InstructionComposer $composer;

    #[Override]
    final public function title(): string
    {
        return __('profiles.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Profile::query()->offered()->mainAgentFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::IdCard,
            'title' => __('profiles.empty_notice.title'),
            'text' => __('profiles.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('profiles.actions.label'), DialogReferenceData::to(CreateProfileCommand::class));

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        return [ProfileForm::forNew($this->composer)];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('profiles.index');
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('profiles.landing.way_line');
    }

    #[Override]
    final protected function topComponent(): Option
    {
        return self::relativeComponent('components/image/UnsavedToolkits');
    }
}
