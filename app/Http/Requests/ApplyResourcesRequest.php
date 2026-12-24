<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Machine\MachineShares;
use App\Engine\Options\Option;

/**
 * The four sliders of the Resources section, each with the value a user chose or nothing while it is calculated.
 */
final class ApplyResourcesRequest extends SettingRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $agentsLimit = MachineShares::AGENTS_LIMIT;

        return [
            'total' => ['present', 'nullable', 'integer', 'min:1024'],
            'agentMemory' => ['present', 'nullable', 'integer', 'min:1024'],
            'agents' => ['present', 'nullable', 'integer', 'min:1', "max:{$agentsLimit}"],
            'commands' => ['present', 'nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * The value of the slider; none while it is calculated.
     *
     * @param  string  $slider
     * @return Option<int>
     */
    public function chosen(string $slider): Option
    {
        return Option::when($this->filled($slider), $this->integer($slider));
    }
}
