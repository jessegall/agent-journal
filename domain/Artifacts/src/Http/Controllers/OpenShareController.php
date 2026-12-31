<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\ShareRecordDialog;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Http\Requests\ArtifactShareRequest;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Http\RedirectResponse;

/**
 * Leads an address about sharing one version to that version, with its share dialog open.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class OpenShareController
{
    public function __construct(private PageActionResponder $responder) {}

    public function __invoke(ArtifactShareRequest $request): RedirectResponse
    {
        $artifact = $request->record();
        $address = route('artifacts.version', [$artifact->id, $request->versionNumber()]);
        $record = RecordReference::of($artifact)->toText();

        return $this->responder->redirectWithDialog(
            $address,
            DialogReferenceData::forRecord(ShareRecordDialog::class, $record),
        );
    }
}
