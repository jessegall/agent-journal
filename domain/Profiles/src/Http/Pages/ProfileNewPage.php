<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\Concerns\HasNewProfileForm;
use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Domain\Profiles\Http\Requests\ProfileNewRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page a new profile is made on, laid out as the page of a profile, in place of the list.
 */
#[TypeScript]
#[Route('/profiles/new', 'profiles.new')]
#[PageRequest(ProfileNewRequest::class)]
final class ProfileNewPage extends ProfilesPageLayout
{
    use HasNewProfileForm;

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
        return new Some($this->formComponent());
    }

    /**
     * {@inheritDoc}
     */
    protected function createHref(): string
    {
        return route('profiles.store');
    }
}
