<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's one-time setup of an application's OAuth client: its id and secret, posted straight to the journal and
 * never flashed back into the session if it is refused.
 */
final class SaveIntegrationApplicationRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    protected $dontFlash = ['clientSecret'];

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'clientId' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9._-]+$/',
            ],
            'clientSecret' => [
                'required',
                'string',
                'max:1024',
            ],
        ];
    }

    public function clientId(): string
    {
        return $this->string('clientId')->toString();
    }

    public function clientSecret(): string
    {
        return $this->string('clientSecret')->toString();
    }
}
