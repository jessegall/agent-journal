<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Data\NewProfileData;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Domain\Profiles\Http\Requests\ProfileNewRequest;
use Domain\Profiles\Http\Support\ProfilePageReader;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page a new profile is made on, laid out as the page of a profile, in place of the list.
 */
#[TypeScript]
#[Route('/profiles/new', 'profiles.new')]
#[PageRequest(ProfileNewRequest::class)]
final class ProfileNewPage extends ProfilesPageLayout
{
    #[Hidden, FromContainer(ProfilePageReader::class)]
    public ProfilePageReader $pages;

    /**
     * What the new profile starts with and can choose, read again after each change of a profile or an image.
     */
    #[Computed]
    public LiveProp|NewProfileData $newProfile {
        get => DataResolver::liveReadOf($this->pages->readNew(...), [ProfileEvent::class, ToolkitImageEvent::class]);
    }

    /**
     * The new profile takes the whole page.
     */
    #[Override]
    protected function isListHidden(): bool
    {
        return true;
    }

    /**
     * The fields of the new profile, filled in place.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/NewProfile');
    }
}
