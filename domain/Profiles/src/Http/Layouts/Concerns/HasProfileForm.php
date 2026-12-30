<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts\Concerns;

use App\Engine\Data\PageComponentData;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use Closure;
use Domain\Profiles\Data\AddressRequestData;
use Domain\Profiles\Data\ProfileAgentData;
use Domain\Profiles\Data\ProfileImageData;
use Domain\Profiles\Data\ProfileOptionsData;
use Domain\Profiles\Data\ProfilePageData;
use Domain\Profiles\Events\AddressRequestEvent;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Http\Support\ProfilePageReader;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The form of one profile, edited in place, for the page of Profiles and for a page another domain builds on it.
 */
trait HasProfileForm
{
    #[Hidden, FromContainer(ProfilePageReader::class)]
    public ProfilePageReader $pages;

    /**
     * What the page shows and changes of the profile itself.
     */
    #[Computed]
    public LiveProp|ProfilePageData $profile {
        get => $this->liveInProfile($this->pages->read(...), [ProfileEvent::class]);
    }

    /**
     * What its agents run on, with the drivers and models there are.
     */
    #[Computed]
    public LiveProp|ProfileAgentData $profileAgent {
        get => $this->liveInProfile($this->pages->agentOf(...), [ProfileEvent::class, AccountEvent::class]);
    }

    /**
     * The image its agents start on, among those there are.
     */
    #[Computed]
    public LiveProp|ProfileImageData $profileImage {
        get => $this->liveInProfile($this->pages->imageOf(...), [ProfileEvent::class, ToolkitImageEvent::class]);
    }

    /**
     * The addresses its agents requested that wait for a user.
     *
     * @var LiveProp|list<AddressRequestData>
     */
    #[Computed]
    #[DataCollectionOf(AddressRequestData::class)]
    public LiveProp|array $addressRequests {
        get => $this->liveInProfile($this->pages->addressRequestsOf(...), [AddressRequestEvent::class]);
    }

    /**
     * What the form offers whatever the profile holds.
     */
    #[Computed]
    public ClosureLazy|ProfileOptionsData $profileOptions {
        get => Lazy::closure(fn (): ProfileOptionsData => $this->pages->optionsOf($this->formProfile()));
    }

    /**
     * The buttons a page puts in its header besides the menu of the profile.
     *
     * @var ClosureLazy|list<PageActionData>
     */
    #[Computed]
    public ClosureLazy|array $formActions {
        get => Lazy::closure($this->formActions(...));
    }

    /**
     * The words the form shows in place of the journal's own, each by its key under profiles.frontend.
     *
     * @var ClosureLazy|array<string, string>
     */
    #[Computed]
    public ClosureLazy|array $words {
        get => Lazy::closure($this->formWords(...));
    }

    /**
     * The sections a page adds below the form.
     *
     * @var ClosureLazy|list<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|array $formSections {
        get => Lazy::closure($this->formSections(...));
    }

    /**
     * The words that replace those of the journal; none unless a page says otherwise.
     *
     * @return array<string, string>
     */
    protected function formWords(): array
    {
        return [];
    }

    /**
     * The sections below the form; none unless a page adds some.
     *
     * @return list<PageComponentData>
     */
    protected function formSections(): array
    {
        return [];
    }

    /**
     * The component that draws the form, for the page to show.
     */
    final protected function formComponent(): PageComponentData
    {
        return PageComponentData::ofPage(ProfilePageReader::class, 'exports/ProfileForm');
    }

    /**
     * The id of the profile the form edits.
     */
    abstract protected function formProfileId(): string;

    /**
     * The buttons in the header; none unless a page adds some.
     *
     * @return list<PageActionData>
     */
    protected function formActions(): array
    {
        return [];
    }

    /**
     * A part of the form, read again after these events in the profile.
     *
     * @param  Closure(Profile): mixed  $read
     * @param  list<class-string>  $groups
     * @return LiveProp
     */
    private function liveInProfile(Closure $read, array $groups): LiveProp
    {
        return DataResolver::liveReadInRecord(
            fn (): mixed => $read($this->formProfile()),
            $groups,
            RecordReference::to(Profile::class, $this->formProfileId()),
        );
    }

    /**
     * The profile the form edits, which its parts read once.
     */
    private function formProfile(): Profile
    {
        return once(fn (): Profile => Profile::query()->withRemoved()->offered()->findOrFail($this->formProfileId()));
    }
}
