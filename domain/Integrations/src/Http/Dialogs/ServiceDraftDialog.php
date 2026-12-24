<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Support\ServiceDraftCache;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A step about a service that is not saved yet.
 */
abstract class ServiceDraftDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(ServiceDraftCache::class)]
    public ServiceDraftCache $drafts;

    /**
     * The service the dialog is about, as it signs in.
     */
    final protected function draft(): ServiceDraftData
    {
        return $this->drafts->get($this->request->recordId());
    }
}
