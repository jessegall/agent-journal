<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Extensions\Events\ExtensionEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ExtensionLookData;
use App\Http\Layouts\Settings\ExtensionsPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingExtensionVersionRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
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
     * What the version is, read again as the install or a fetch changes.
     */
    #[DataResolver(ExtensionLookDataResolver::class, reloadSignals: [ExtensionEvent::class, UpdateEvent::class])]
    public LiveProp|ExtensionLookData $look;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $version = $this->request->version();

        return SettingGroupData::from([
            'key' => 'extensions',
            'title' => $version->extension->title->getOrElse($version->extension->package),
            'line' => $version->facts->description->getOrElse(''),
            'settings' => [],
            'back' => $this->backToList(),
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
