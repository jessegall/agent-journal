<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\RecordReader;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use Domain\Profiles\Data\ProfilePageData;
use Domain\Profiles\Events\AddressRequestEvent;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Http\Dialogs\ProfileReviewDialog;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Http\Support\ProfilePageReader;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of one profile beside the list, edited in place, with the panels any domain adds to a profile as child
 * screens; the profile alone opens none.
 */
#[Dialog(ProfileReviewDialog::class)]
abstract class ProfileShowPageLayout extends ProfilesPageLayout
{
    use HasPublicationReview;
    use HasRecordReader;

    #[Hidden, FromContainer(ProfileRequest::class)]
    public ProfileRequest $request;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[Hidden, FromContainer(ProfilePageReader::class)]
    public ProfilePageReader $pages;

    #[RecordReader(ProfileRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * What the page shows and changes of the profile, read again after each change of it, of an image or of the
     * addresses agents requested for it.
     */
    #[Computed]
    public LiveProp|ProfilePageData $profile {
        get => DataResolver::liveReadInRecord(
            $this->readProfile(...),
            [ProfileEvent::class, ToolkitImageEvent::class, AddressRequestEvent::class],
            RecordReference::to(Profile::class, $this->request->recordId()),
        );
    }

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
    final protected function reviewDialog(): DialogReferenceData
    {
        return DialogReferenceData::forRecord(ProfileReviewDialog::class, $this->request->recordId());
    }

    /**
     * The profile's own reader, edited in place, with its panel beside it.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    final protected function slotComponent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'components/reader/ProfileReader'));
    }

    /**
     * What the page shows of the profile.
     */
    private function readProfile(): ProfilePageData
    {
        return $this->pages->read($this->request->record());
    }

    /**
     * The panel beside the profile.
     */
    private function panelOf(): PagePanelData
    {
        return $this->childScreens->panelOf(
            ProfilePanelPageLayout::class,
            'profile',
            __('profiles.panels.label'),
            ['profile' => $this->request->recordId()],
            'profiles.show',
            $this->openPanelPage(),
        );
    }
}
