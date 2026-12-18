<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that lists the files an agent changed in its checkout, and the Review action that opens it.
 */
final readonly class CheckoutChangesDialog extends ProjectComponentDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function namePrefix(): string
    {
        return 'projects.changes.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function component(): string
    {
        return 'components/checkout/CheckoutChangesDialog';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'checkoutId';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(string $recordId): string
    {
        return __('projects.checkout_changes_dialog.review');
    }
}
