<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use Override;

/**
 * The dialog that lists the files an agent changed in its checkout, and the Review action that opens it.
 */
final readonly class CheckoutChangesDialog extends ProjectPageDialog
{
    /**
     * The name.
     */
    protected const string NAME = 'projects.changes.';

    /**
     * The component.
     */
    protected const string COMPONENT = 'components/checkout/CheckoutChangesDialog';

    /**
     * The value.
     */
    protected const string VALUE = 'checkoutId';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function label(string $recordId): string
    {
        return __('projects.checkout_changes_dialog.review');
    }
}
