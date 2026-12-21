<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use App\Http\Data\UsersData;
use App\Http\Support\OwnerCheck;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\SettingGroupPageLayout;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Users section of the settings: who can sign in, for an owner to add, change and delete; not found for anyone else.
 */
#[TypeScript]
#[Route('/settings/users', 'settings.users', ['auth'])]
final class UsersSettingsPage extends SettingGroupPageLayout
{
    #[Hidden, FromContainer(OwnerCheck::class)]
    public OwnerCheck $owner;

    #[DataResolver(UsersDataResolver::class)]
    public ClosureLazy|UsersData $users;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        if (! $this->owner->passes()) {
            throw new NotFoundHttpException();
        }

        return $this->sectionOf(SettingGroup::Users);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sectionContent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'pages/settings/partials/Users'));
    }
}
