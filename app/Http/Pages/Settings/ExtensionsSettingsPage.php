<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\DomainSwitches\Events\DomainSwitchEvent;
use App\Engine\Extensions\Events\ExtensionEvent;
use App\Engine\Extensions\Events\ExtensionLookupEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ExtensionFetchData;
use App\Http\Data\ExtensionFieldData;
use App\Http\Data\ExtensionListData;
use App\Http\Layouts\Settings\ExtensionsPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingExtensionsRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Extensions section of the settings: the field a link is pasted in, and what is installed.
 */
#[TypeScript]
#[PageRequest(SettingExtensionsRequest::class)]
#[Route('/settings/extensions', 'settings.extensions', ['auth', OwnerGuard::class])]
final class ExtensionsSettingsPage extends ExtensionsPageLayout
{
    /**
     * The rows, read again as an extension, an update or a switch changes.
     */
    #[DataResolver(ExtensionListDataResolver::class, reloadSignals: [
        ExtensionEvent::class,
        UpdateEvent::class,
        DomainSwitchEvent::class,
    ])]
    public LiveProp|ExtensionListData $extensions;

    /**
     * How the viewer's last look at a link stands, read again as it goes on; none when they asked for none lately.
     *
     * @var LiveProp|Option<ExtensionFetchData>
     */
    #[DataResolver(ExtensionFetchDataResolver::class, reloadSignals: [ExtensionLookupEvent::class])]
    public LiveProp|Option $extensionFetch;

    /**
     * The field a link is pasted in.
     */
    #[DataResolver(ExtensionFieldDataResolver::class)]
    public ClosureLazy|ExtensionFieldData $extensionField;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/ExtensionList'));
    }
}
