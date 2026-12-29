<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts\Concerns;

use App\Engine\Data\PageComponentData;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use Domain\Profiles\Data\ProfilePageData;
use Domain\Profiles\Events\AddressRequestEvent;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Http\Support\ProfilePageReader;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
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
     * What the page shows and changes of the profile, read again after each change of it, of an image or of the
     * addresses agents requested for it.
     */
    #[Computed]
    public LiveProp|ProfilePageData $profile {
        get => DataResolver::liveReadInRecord(
            $this->readProfile(...),
            [ProfileEvent::class, ToolkitImageEvent::class, AddressRequestEvent::class, AccountEvent::class],
            RecordReference::to(Profile::class, $this->formProfileId()),
        );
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
     * What the page shows of the profile.
     */
    private function readProfile(): ProfilePageData
    {
        $profile = Profile::query()->withRemoved()->offered()->findOrFail($this->formProfileId());

        return $this->pages->read($profile);
    }
}
