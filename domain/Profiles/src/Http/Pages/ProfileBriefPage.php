<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ProfileShowPageLayout;
use Domain\Profiles\Http\Requests\ProfileBriefRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The brief of one profile, beside the list.
 */
#[TypeScript]
#[PageRequest(ProfileBriefRequest::class)]
#[Route('/profiles/{profile}/brief', 'profiles.brief')]
final class ProfileBriefPage extends ProfileShowPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openTab(): string
    {
        return 'brief';
    }
}
