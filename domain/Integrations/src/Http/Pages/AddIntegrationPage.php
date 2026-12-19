<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Http\Layouts\ChoiceDialogPageLayout;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\IntegrationRegistry;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add integration dialog: a card for each service that can be connected, over the page it was opened from.
 */
#[TypeScript]
#[Route('/integrations/add', 'integrations.add')]
final class AddIntegrationPage extends ChoiceDialogPageLayout
{
    #[Hidden, FromContainer(IntegrationRegistry::class)]
    public IntegrationRegistry $services;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogTitle(): string
    {
        return __('integrations.actions.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('integrations.pages.add_integration.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function options(): array
    {
        return array_map(self::optionOf(...), $this->services->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function closeHref(): string
    {
        return route('integrations.index');
    }

    /**
     * The card that starts connecting an account of the service.
     */
    private static function optionOf(IntegrationManifestData $service): SetupOptionData
    {
        return SetupOptionData::linkTo(
            $service->connectHref(),
            $service->key,
            $service->icon(),
            $service->name,
            $service->line(),
        );
    }
}
