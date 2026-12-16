<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * One request to the credentials container: the secret to seal, or the reference to open or erase, with its owner.
 */
final class CredentialServiceRequest extends FormRequest
{
    /**
     * The seal.
     */
    private const string SEAL = 'credentials.seal';

    /**
     * The open.
     */
    private const string OPEN = 'credentials.open';

    /**
     * What each operation needs, by the name of its route.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $reference = [
            'required',
            'string',
            'regex:/^k[0-9]+-[0-9a-z]{26}$/',
        ];

        $owner = [
            'required',
            'string',
            'max:200',
        ];

        $secret = [
            'required',
            'string',
            'max:1000',
        ];

        return match (true) {
            $this->routeIs(self::SEAL) => [
                'secret' => $secret,
                'owner' => $owner,
            ],
            $this->routeIs(self::OPEN) => [
                'reference' => $reference,
                'owner' => $owner,
            ],
            default => ['reference' => $reference],
        };
    }

    /**
     * The secret to seal.
     */
    public function secret(): string
    {
        return $this->string('secret')->toString();
    }

    /**
     * The reference of the secret to open or erase.
     */
    public function reference(): string
    {
        return $this->string('reference')->toString();
    }

    /**
     * The owner the secret is sealed for.
     */
    public function owner(): string
    {
        return $this->string('owner')->toString();
    }
}
