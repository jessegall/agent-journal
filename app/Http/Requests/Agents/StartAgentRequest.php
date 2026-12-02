<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner starts an agent: its name, its profile, the driver and account it runs on, and the model and effort.
 */
final class StartAgentRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:80',
            ],
            'driver' => [
                'required',
                'string',
                'max:64',
            ],
            'accountId' => [
                'required',
                'ulid',
            ],
            'model' => [
                'required',
                'string',
                'max:128',
            ],
            'effort' => [
                'required',
                'string',
                'max:32',
            ],
            'profileKey' => [
                'required',
                'string',
                'max:100',
            ],
        ];
    }

    public function name(): string
    {
        return $this->string('name')->trim()->toString();
    }

    public function driver(): string
    {
        return $this->string('driver')->toString();
    }

    public function accountId(): string
    {
        return $this->string('accountId')->lower()->toString();
    }

    public function model(): string
    {
        return $this->string('model')->trim()->toString();
    }

    public function effort(): string
    {
        return $this->string('effort')->trim()->toString();
    }

    public function profileKey(): string
    {
        return $this->string('profileKey')->trim()->toString();
    }
}
