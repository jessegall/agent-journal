<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\ChoiceDialog;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Domain\Integrations\Enums\SentryPlace;
use Override;

/**
 * Chooses which Sentry to connect: that of sentry.io, or one on a server of one's own.
 */
final class SentryDialog extends ChoiceDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.sentry.name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function heading(): string
    {
        return __('integrations.sentry.question');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('integrations.sentry.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function options(): array
    {
        return array_map(self::optionOf(...), SentryPlace::cases());
    }

    /**
     * The card that opens the form of the place.
     */
    private static function optionOf(SentryPlace $place): SetupOptionData
    {
        $form = DialogReferenceData::forRecord(SentryAddressDialog::class, $place->value);

        return SetupOptionData::opening($form, $place->value, Icon::Sentry, $place->label(), $place->line());
    }
}
