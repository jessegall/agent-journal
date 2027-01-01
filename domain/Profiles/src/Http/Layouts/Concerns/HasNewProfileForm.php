<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts\Concerns;

use App\Engine\Data\PageComponentData;
use App\Engine\Drivers\Accounts\Events\AccountEvent;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use Domain\Profiles\Data\NewProfileData;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Http\Support\ProfilePageReader;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The form of a new profile, for the page of Profiles and for a page another domain builds on it.
 */
trait HasNewProfileForm
{
    #[Hidden, FromContainer(ProfilePageReader::class)]
    public ProfilePageReader $pages;

    /**
     * What the new profile starts with and can choose, read again after each change of a profile or an image.
     */
    #[Computed]
    public LiveProp|NewProfileData $newProfile {
        get => DataResolver::liveReadOf($this->readNewProfile(...), [
            ToolkitImageEvent::class,
            AccountEvent::class,
            ...$this->startSignals(),
        ]);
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
     * Where the form is sent to create the profile.
     */
    abstract protected function createHref(): string;

    /**
     * The id of the profile whose values the form starts with; none for an empty form.
     *
     * @return Option<string>
     */
    protected function startsFrom(): Option
    {
        return new None();
    }

    /**
     * The changes of profiles the form follows: none for an empty one, which no profile changes.
     *
     * @return list<class-string>
     */
    private function startSignals(): array
    {
        if ($this->startsFrom()->isEmpty()) {
            return [];
        }

        return [ProfileEvent::class];
    }

    /**
     * What the page of a new profile starts with.
     */
    private function readNewProfile(): NewProfileData
    {
        return $this->pages->readNew($this->createHref(), $this->startsFrom());
    }
}
