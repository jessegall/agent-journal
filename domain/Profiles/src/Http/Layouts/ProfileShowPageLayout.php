<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\RecordReader;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordReaderData;
use App\Http\Data\ShippedPartData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Data\PagePanelData;
use Domain\Profiles\Data\ProfileTabData;
use Domain\Profiles\Http\Dialogs\ProfileReviewDialog;
use Domain\Profiles\Http\Layouts\Concerns\HasProfileForm;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Http\Resolvers\ProfileOriginalsResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
    use HasProfileForm;
    use HasPublicationReview;
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(ProfileRequest::class)]
    public ProfileRequest $request;

    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[RecordReader(ProfileRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The changed parts of a shipped profile beside the original, read when a user asks to see it.
     *
     * @var OptionalProp|list<ShippedPartData>
     */
    #[DataCollectionOf(ShippedPartData::class)]
    #[DataResolver(ProfileOriginalsResolver::class)]
    public OptionalProp|array $originals;

    /**
     * The parts of the profile's page, each with its own address.
     *
     * @var ClosureLazy|list<ProfileTabData>
     */
    #[Computed]
    #[DataCollectionOf(ProfileTabData::class)]
    public ClosureLazy|array $tabs {
        get => Lazy::closure($this->tabsOf(...));
    }

    /**
     * Which of the parts is open.
     */
    #[Computed]
    public ClosureLazy|string $tab {
        get => Lazy::closure($this->openTab(...));
    }

    /**
     * The panel beside the profile, with the child screens of a profile as its tabs.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure($this->panelOf(...));
    }

    /**
     * {@inheritDoc}
     */
    final protected function formProfileId(): string
    {
        return $this->request->recordId();
    }

    /**
     * The part of the page that is open.
     */
    protected function openTab(): string
    {
        return 'overview';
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
        return Some::create($this->formComponent());
    }

    /**
     * A link for each part of the page.
     *
     * @return list<ProfileTabData>
     */
    private function tabsOf(): array
    {
        $routes = [
            'overview' => 'profiles.show',
            'brief' => 'profiles.brief',
            'access' => 'profiles.access',
        ];

        $tabs = [];

        foreach ($routes as $tab => $route) {
            $tabs[] = ProfileTabData::from([
                'label' => __("profiles.pages.tabs.{$tab}"),
                'href' => route($route, $this->request->recordId()),
                'isOpen' => $tab === $this->openTab(),
            ]);
        }

        return $tabs;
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
