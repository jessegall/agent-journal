<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Settings\DomainSettingsPage;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Contracts\PanelScreen;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One domain's section of the settings with a panel of that domain open beside it. A domain adds a panel to its own
 * section by listing its page, which extends this one and names the domain, among its child screens.
 */
#[ParentPage(DomainSettingsPage::class)]
abstract class DomainSettingsPanelPageLayout extends DomainSettingsPageLayout implements PanelScreen
{
    /**
     * The domain whose section the panel opens beside.
     *
     * @return class-string<Domain>
     */
    abstract public static function domain(): string;

    /**
     * The section of the panel's own domain; not found beside the section of another domain.
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $isSectionDomain = $this->request->domain()::class === static::domain();

        if (! $isSectionDomain) {
            throw new NotFoundHttpException();
        }

        return parent::openSection();
    }

    /**
     * The page itself is the open panel.
     *
     * @return Option<class-string<self>>
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return new Some(static::class);
    }
}
