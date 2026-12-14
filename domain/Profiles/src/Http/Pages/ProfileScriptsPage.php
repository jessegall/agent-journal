<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Data\ProfileScriptsPanelData;
use Domain\Profiles\Http\Layouts\ProfilePanelPageLayout;
use Domain\Profiles\Http\Resolvers\ProfileScriptsPanelDataResolver;
use Domain\Scripts\ScriptsDomain;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile with its scripts beside it, which run for the agents on it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ScriptsDomain::class)]
#[Route('/profiles/{profile}/scripts', 'profiles.scripts')]
final class ProfileScriptsPage extends ProfilePanelPageLayout
{
    public const string ROUTE = '/profiles/{profile}/scripts';

    #[DataResolver(ProfileScriptsPanelDataResolver::class)]
    public ClosureLazy|ProfileScriptsPanelData $scripts;

    #[Override]
    public static function key(): string
    {
        return 'scripts';
    }

    #[Override]
    public static function label(): string
    {
        return __('profiles.pages.scripts.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Command;
    }

    #[Override]
    public static function route(): string
    {
        return 'profiles.scripts';
    }

    #[Override]
    public static function position(): int
    {
        return 10;
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/reader/ProfileScriptsPanel');
    }
}
