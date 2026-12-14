<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\InstructionPreviewData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PublicationReviewData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Http\Resolvers\ProfilePreviewResolver;
use Domain\Profiles\Http\Resolvers\ProfileReviewResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of one profile beside the list, with the panels any domain adds to a profile as child screens; the
 * profile alone opens none.
 */
abstract class ProfileShowPageLayout extends ProfilesPageLayout
{
    use HasPublicationReview;
    use HasRecordReader;

    #[Hidden, FromContainer(ProfileRequest::class)]
    public ProfileRequest $request;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[RecordReader(ProfileRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * What each agent of the profile would get differently, read only when the review opens.
     */
    #[DataResolver(ProfileReviewResolver::class)]
    public OptionalProp|PublicationReviewData $review;

    /**
     * What an agent of the profile reads, read only when Preview opens or another agent is chosen.
     */
    #[DataResolver(ProfilePreviewResolver::class)]
    public OptionalProp|InstructionPreviewData $preview;

    /**
     * The panel beside the profile, with the child screens of a profile as its tabs.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure($this->panelOf(...));
    }

    /**
     * The panel the page has open; none for the profile alone.
     *
     * @return Option<class-string<ProfilePanelPageLayout>>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
    }

    /**
     * The agents that work by the profile.
     *
     * @return Option<list<string>>
     */
    final protected function reviewedActorIds(): Option
    {
        $profile = $this->request->record();

        return new Some($profile->agentActorIds());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function dialogs(): array
    {
        return [
            InstructionPreviewData::pageDialog(),
            $this->reviewDialog(),
        ];
    }

    /**
     * The profile's reader with its panel beside it.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    final protected function slotComponent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/reader/ProfileReader'));
    }

    /**
     * The panel beside the profile.
     */
    private function panelOf(): PagePanelData
    {
        $open = $this->openPanelPage();
        $parameters = ['profile' => $this->request->recordId()];

        $tabs = $this->childScreens->tabsOf(ProfilePanelPageLayout::class, $parameters);
        $closeHref = route('profiles.show', $parameters);

        return PagePanelData::ofChildScreens('profile', __('profiles.panel_of.label'), $tabs, $open, $closeHref);
    }
}
