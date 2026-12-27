<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Downloads the connection script from an unused line.
 */
#[Scoped]
final class ShowMachineLineRequest extends FormRequest
{
    /**
     * The code in the address of the connection script.
     */
    public function code(): string
    {
        return (string) $this->route('code');
    }
}
