<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\ChoiceDialog;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Integrations\Dto\ServiceChoice;
use Domain\Integrations\Http\Support\ServiceChoiceReader;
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
    #[Hidden, FromContainer(ServiceChoiceReader::class)]
    public ServiceChoiceReader $choices;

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
        return array_map(self::optionOf(...), $this->choices->all());
    }

    /**
     * The card that starts connecting it.
     */
    private static function optionOf(ServiceChoice $choice): SetupOptionData
    {
        return SetupOptionData::opening($choice->dialog, $choice->key, $choice->icon, $choice->name, $choice->line);
    }
}
