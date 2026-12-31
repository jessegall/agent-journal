<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Extensions\Events\ExtensionInstallEvent;
use App\Engine\Extensions\Events\ExtensionLookupEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ExtensionFetchData;
use App\Http\Data\ExtensionInstallData;
use App\Http\Data\ExtensionLookData;
use App\Http\Layouts\Settings\ExtensionsPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingExtensionVersionRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Support\ExtensionFrames;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One version of an extension: what it is before the yes, and how its install goes after it.
 */
#[TypeScript]
#[PageRequest(SettingExtensionVersionRequest::class)]
#[Route('/settings/extensions/versions/{version}', 'settings.extensions.versions', ['auth', OwnerGuard::class])]
final class ExtensionVersionSettingsPage extends ExtensionsPageLayout
{
    #[Hidden, FromContainer(SettingExtensionVersionRequest::class)]
    public SettingExtensionVersionRequest $request;

    /**
     * What the version is, which stays the same while it is installed.
     */
    #[DataResolver(ExtensionLookDataResolver::class)]
    public ClosureLazy|ExtensionLookData $look;

    /**
     * The way to install it and how that goes, read again as the install or a fetch changes.
     */
    #[DataResolver(ExtensionInstallDataResolver::class, reloadSignals: [
        ExtensionInstallEvent::class,
        UpdateEvent::class,
    ])]
    public LiveProp|ExtensionInstallData $extensionInstall;

    /**
     * How the viewer's last look at a link stands, which Check again watches.
     *
     * @var LiveProp|Option<ExtensionFetchData>
     */
    #[DataResolver(ExtensionFetchDataResolver::class, reloadSignals: [ExtensionLookupEvent::class])]
    public LiveProp|Option $extensionFetch;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $version = $this->request->version();

        return SettingGroupData::from([
            'key' => 'extensions',
            'title' => ExtensionFrames::nameOf($version->extension),
            'line' => $version->facts->description,
            'settings' => [],
            'back' => $this->backToList(),
            'isHeadless' => true,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/ExtensionLook'));
    }
}
