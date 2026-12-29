<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Data\CheckoutChangesData;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\RecordedContents;
use Override;

/**
 * The files one agent changed in its checkout, as the last inspection recorded them.
 *
 * @implements PageResolver<CheckoutChangesData>
 */
final readonly class CheckoutChangesResolver implements PageResolver
{
    public function __construct(private DialogRequest $request, private RecordedContents $recorded) {}

    /**
     * The changed files, with what stands in place of them while there are none; asks for an inspection that is due.
     */
    #[Override]
    public function resolve(): CheckoutChangesData
    {
        $checkoutId = $this->request->recordId();
        $checkout = ProjectCheckout::query()->notEnded()->with('project')->findOrFail($checkoutId);
        $storage = $checkout->project->getStorage($checkout->storage_id);

        $this->recorded->inspectWhenDue($storage);

        $files = [];
        $notice = __('projects.storage_delete_dialog.checking');

        foreach ($this->recorded->find($storage) as $record) {
            $files = $record->changed;

            $notice = $record->contents->isDefined()
                ? __('projects.checkout_changes_dialog.nothing_changed')
                : __('projects.refused.changes_unread');
        }

        return CheckoutChangesData::from([
            'checkoutId' => $checkout->id,
            'files' => $files,
            'notice' => $notice,
        ]);
    }
}
