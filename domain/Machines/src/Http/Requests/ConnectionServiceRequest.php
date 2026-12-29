<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Requests;

use Domain\Machines\Support\ConnectionSecrets;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The base of what the connection service asks PHP, which lets in only who shows its secret.
 */
#[Scoped]
abstract class ConnectionServiceRequest extends FormRequest
{
    /**
     * Whether the secret of the service came with the request.
     */
    public function authorize(ConnectionSecrets $secrets): bool
    {
        return $secrets->isOfService((string) $this->bearerToken());
    }

    /**
     * A wrong or missing secret is answered 401, after which the service reads it again.
     */
    protected function failedAuthorization(): never
    {
        abort(401);
    }
}
