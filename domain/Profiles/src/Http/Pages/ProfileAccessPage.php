<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ProfileShowPageLayout;
use Domain\Profiles\Http\Requests\ProfileAccessRequest;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The access of one profile, beside the list.
 */
#[TypeScript]
#[PageRequest(ProfileAccessRequest::class)]
#[Route('/profiles/{profile}/access', 'profiles.access')]
final class ProfileAccessPage extends ProfileShowPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openTab(): string
    {
        return 'access';
    }
}
