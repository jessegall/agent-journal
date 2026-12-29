<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The base of what a line for Runs processes fetches, by the number in its address.
 */
#[Scoped]
abstract class MachineLineRequest extends FormRequest
{
    /**
     * The number of the line.
     */
    public function number(): string
    {
        return (string) $this->route('number');
    }
}
