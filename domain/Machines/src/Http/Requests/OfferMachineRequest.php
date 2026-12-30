<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\OptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Requests a single-use line that lets a machine host agents, a new one or one the user has.
 */
#[Scoped]
final class OfferMachineRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['machineId' => ['nullable', 'ulid']];
    }

    /**
     * The machine the line is for; none for a new one.
     *
     * @return Option<string>
     */
    public function machineId(): Option
    {
        return OptionalInput::addressStringOf($this, 'machineId');
    }
}
