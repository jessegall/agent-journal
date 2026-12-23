<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Automation\Models\Automation;
use Illuminate\Container\Attributes\Scoped;
use Override;

/** The record whose history is being opened. */
#[Scoped]
final class AutomationHistoryRequest extends RecordRequest
{
    private Automation $automation;

    #[Override]
    public function record(): Automation
    {
        return $this->automation ??= Automation::query()->findOrFail($this->recordId());
    }

    #[Override]
    protected function routeParameter(): string
    {
        return 'automation';
    }
}
