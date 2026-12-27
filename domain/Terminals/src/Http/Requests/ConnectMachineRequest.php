<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Data\ConnectMachineData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A machine that confirmed the connection and presents an unused line.
 */
#[Scoped]
final class ConnectMachineRequest extends FormRequest
{
    /**
     * The code and the machine's explicit consent.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/\A[a-f0-9]{12}\z/'],
            'accepted' => ['accepted'],
        ];
    }

    /**
     * The code the machine received.
     */
    public function code(): string
    {
        return $this->string('code')->toString();
    }

    /**
     * The name and key digest are validated together as command input.
     */
    public function connection(): ConnectMachineData
    {
        $input = $this->only(['name', 'keyDigest']);

        return ConnectMachineData::validateAndCreate($input);
    }
}
