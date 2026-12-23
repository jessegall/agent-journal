<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\AppEnvironment;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Requests\SettingDeveloperRequest;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Developer section of the settings: how the journal takes in changes to its code while it is developed; not found
 * in any other environment.
 */
#[TypeScript]
#[Route('/settings/developer', 'settings.developer', ['auth'])]
#[PageRequest(SettingDeveloperRequest::class)]
final class DeveloperSettingsPage extends SettingGroupPageLayout
{
    #[Hidden, FromContainer(AppEnvironment::class)]
    public AppEnvironment $environment;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        if (! $this->environment->isDevelopment()) {
            throw new NotFoundHttpException();
        }

        return $this->sectionOf(SettingGroup::Developer);
    }
}
