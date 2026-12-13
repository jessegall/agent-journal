<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageDialogData;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Models\ProjectCheckout;

/**
 * The dialog that lists the files an agent changed in its checkout, and the Review action that opens it.
 */
final readonly class CheckoutChangesDialog
{
    private const string NAME = 'projects.changes.';

    private const string COMPONENT = 'components/checkout/CheckoutChangesDialog';

    /**
     * The checkout's dialog as the project's page declares it.
     */
    public static function of(ProjectCheckout $checkout): PageDialogData
    {
        $component = PageComponentData::ofPage(ProjectShowPage::class, self::COMPONENT);

        return PageDialogData::from([
            'name' => self::NAME.$checkout->id,
            'component' => $component,
            'values' => [
                'checkoutId' => $checkout->id,
            ],
        ]);
    }

    /**
     * Review, which opens the checkout's dialog.
     */
    public static function reviewActionOf(ProjectCheckout $checkout): PageActionData
    {
        return PageActionData::dialog(__('projects.checkout_changes_dialog.review'), self::NAME.$checkout->id);
    }
}
