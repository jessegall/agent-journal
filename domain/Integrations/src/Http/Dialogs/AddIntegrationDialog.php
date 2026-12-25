<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\ChoiceDialog;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Services\GitServerVersionControl;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add integration dialog: a card for each service that can be connected, over the page it was opened from.
 */
#[TypeScript]
final class AddIntegrationDialog extends ChoiceDialog
{
    #[Hidden, FromContainer(IntegrationRegistry::class)]
    public IntegrationRegistry $services;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 1,
            'count' => 2,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.actions.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function heading(): string
    {
        return __('integrations.pages.add_integration.question');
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
        return [
            ...array_map(self::optionOf(...), $this->services->all()),
            self::gitServerOption(),
            ...array_map(self::sourceOptionOf(...), IntegrationSource::cases()),
        ];
    }

    /**
     * The card that starts connecting a Git server.
     */
    private static function gitServerOption(): SetupOptionData
    {
        return SetupOptionData::opening(
            DialogReferenceData::to(GitServerDialog::class),
            GitServerVersionControl::KEY,
            Icon::Branch,
            __('integrations.git_server.name'),
            __('integrations.git_server.line'),
        );
    }

    /**
     * The card that starts reading a service from the source.
     */
    private static function sourceOptionOf(IntegrationSource $source): SetupOptionData
    {
        return SetupOptionData::opening(
            DialogReferenceData::forRecord(ServiceSourceDialog::class, $source->value),
            $source->value,
            Icon::Connections,
            $source->label(),
            $source->line(),
        );
    }

    /**
     * The card that starts connecting an account of the service.
     */
    private static function optionOf(IntegrationManifestData $service): SetupOptionData
    {
        return SetupOptionData::opening(
            $service->connectDialog(),
            $service->key,
            $service->icon(),
            $service->name,
            $service->line(),
        );
    }
}
