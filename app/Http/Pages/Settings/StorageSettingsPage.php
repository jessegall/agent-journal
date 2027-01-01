<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Storage\Events\StorageEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Data\Storage\StorageData;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Middleware\OwnerGuard;
use App\Http\Requests\SettingStorageRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Storage section of the settings: how much the journal takes on the disk, its limit, and each kind with its size.
 */
#[TypeScript]
#[PageRequest(SettingStorageRequest::class)]
#[Route('/settings/storage', 'settings.storage', ['auth', OwnerGuard::class])]
final class StorageSettingsPage extends SettingGroupPageLayout
{
    /**
     * What was measured last, read again after each measurement and clearing.
     */
    #[DataResolver(StorageDataResolver::class, reloadSignals: [StorageEvent::class])]
    public LiveProp|StorageData $storage;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        return $this->sectionOf(SettingGroup::Storage)->withSettingsLabel();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/Storage'));
    }
}
