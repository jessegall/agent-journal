<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Agents;

use App\Agents\Commands\ChooseNextSessionOptions\ChooseNextSessionOptionsCommand;
use App\Agents\Dtos\NextStartChoice;
use App\Deprecated\Http\Requests\DataFormRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends DataFormRequest<NextStartChoice>
 *
 * @deprecated
 */
#[Scoped]
final class ChooseNextSessionOptionsRequest extends DataFormRequest
{
    public function command(): ChooseNextSessionOptionsCommand
    {
        $agentId = (string) $this->route('agent');
        $choice = $this->toData();

        return new ChooseNextSessionOptionsCommand($agentId, $choice->driver, $choice->account(), $choice->model);
    }

    protected function dataClass(): string
    {
        return NextStartChoice::class;
    }
}
