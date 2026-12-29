<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\DomainSwitches\Events\DomainSwitchEvent;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Events\ExtensionEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ExtensionDetailData;
use App\Http\Layouts\Settings\ExtensionsPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingExtensionRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One extension: its name, what it does and the version that runs.
 */
#[TypeScript]
#[PageRequest(SettingExtensionRequest::class)]
#[Route('/settings/extensions/{extension}', 'settings.extensions.show', ['auth', OwnerGuard::class])]
final class ExtensionSettingsPage extends ExtensionsPageLayout
{
    #[Hidden, FromContainer(SettingExtensionRequest::class)]
    public SettingExtensionRequest $request;

    /**
     * The version that runs and what it adds, read again as an install or a switch changes.
     */
    #[DataResolver(ExtensionDetailDataResolver::class, reloadSignals: [
        ExtensionEvent::class,
        UpdateEvent::class,
        DomainSwitchEvent::class,
    ])]
    public LiveProp|ExtensionDetailData $detail;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $extension = $this->request->extension();

        return SettingGroupData::from([
            'key' => 'extensions',
            'title' => $extension->title->getOrElse($extension->package),
            'line' => $extension->installedFacts()
                ->flatMap(static fn (ExtensionFacts $facts) => $facts->description)
                ->getOrElse(''),
            'settings' => [],
            'back' => $this->backToList(),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionHeader(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/ExtensionHeader'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/ExtensionDetail'));
    }
}
