<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Machine\MachineShares;
use App\Engine\Options\Option;

/**
 * The sliders of the Resources section, each with the value a user chose or nothing while it is calculated, and whether
 * processes wait for memory. A slider may go past its end: nothing the user wants is refused.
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
        return [
            'total' => ['present', 'nullable', 'integer', 'min:1024'],
            'agentMemory' => ['present', 'nullable', 'integer', 'min:1024'],
            'agents' => ['present', 'nullable', 'integer', 'min:'.MachineShares::NO_LIMIT],
            'commands' => ['present', 'nullable', 'integer', 'min:1'],
            'shortCommands' => ['present', 'nullable', 'integer', 'min:1'],
            'waitsForMemory' => ['sometimes', 'boolean'],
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

    /**
     * Whether processes wait for memory; none while that is not said or as it is by default.
     *
     * @return Option<bool>
     */
    public function waitsForMemory(): Option
    {
        return Option::when(! $this->boolean('waitsForMemory', true), false);
    }
}
