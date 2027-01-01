<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\ShareRecordDialog;
use App\Http\Menus\RecordShareMenuExtension;
use App\Http\Requests\OpenShareRequest;
use App\Http\Responses\PageActionResponder;
use App\Http\Support\ShownRecordReader;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Opens the share dialog of a record on the page where somebody is.
 */
final readonly class OpenShareRecordController
{
    public function __construct(
        private ShownRecordReader $records,
        private RecordShareMenuExtension $sharing,
        private PageActionResponder $responder,
    ) {}

    /**
     * Leads back with the dialog open; not found for a record that is hidden or has no Share.
     */
    public function __invoke(OpenShareRequest $request): RedirectResponse
    {
        $record = $this->records->sharableReferenceTo($request->reference()->toText());

        if ($this->sharing->actionsFor($record) === []) {
            throw new NotFoundHttpException();
        }

        $dialog = DialogReferenceData::forRecord(ShareRecordDialog::class, $record->toText());

        return $this->responder->backWithDialog($dialog);
    }
}
