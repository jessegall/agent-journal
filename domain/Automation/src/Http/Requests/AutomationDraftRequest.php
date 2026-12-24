<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Automation\Models\AutomationDraft;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request for the page of a draft.
 */
#[Scoped]
final class AutomationDraftRequest extends RecordRequest
{
    private AutomationDraft $draft;

    #[Override]
    public function record(): AutomationDraft
    {
        return $this->draft ??= AutomationDraft::query()->findOrFail($this->recordId());
    }

    #[Override]
    protected function routeParameter(): string
    {
        return 'draft';
    }
}
