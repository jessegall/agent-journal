<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Agents;

use App\Deprecated\Sessions\Commands\ReleaseStopHold\ReleaseStopHoldCommand;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class ReleaseStopHoldRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }

    public function command(): ReleaseStopHoldCommand
    {
        $agentId = (string) $this->route('agent');
        $holdId = (string) $this->route('hold');

        return new ReleaseStopHoldCommand($agentId, $holdId);
    }
}
