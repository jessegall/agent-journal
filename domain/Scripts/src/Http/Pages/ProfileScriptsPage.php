<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Profiles\Http\Layouts\ProfilePanelPageLayout;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Data\ProfileScriptsPanelData;
use Domain\Scripts\Http\Requests\ProfileScriptsRequest;
use Domain\Scripts\Http\Resolvers\ProfileScriptsPanelDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile with its scripts beside it, which run for the agents on it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[PanelComponent('components/reader/ProfileScriptsPanel')]
#[ChildScreen('scripts', 'profiles.scripts', 'scripts.profile_scripts.label', Icon::Command, 10)]
#[PageRequest(ProfileScriptsRequest::class)]
final class ProfileScriptsPage extends ProfilePanelPageLayout
{
    #[DataResolver(ProfileScriptsPanelDataResolver::class)]
    public ClosureLazy|ProfileScriptsPanelData $scripts;
}
