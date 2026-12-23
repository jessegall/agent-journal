<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Automation\Models\Automation;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The shared record lookup for requests on the automations page.
 */
#[Scoped]
abstract class AutomationRequest extends RecordRequest
{
    private Automation $automation;

    #[Override]
    final public function record(): Automation
    {
        return $this->automation ??= Automation::query()->findOrFail($this->recordId());
    }

    #[Override]
    final protected function routeParameter(): string
    {
        return 'automation';
    }
}
