<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Concerns\ParsesIdempotencyKey;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner makes the gateway revision the route names the default, or disables it, under the Idempotency-Key header.
 *
 * @deprecated
 */
#[Scoped]
final class GatewayActionRequest extends FormRequest
{
    use ParsesIdempotencyKey;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return $this->idempotencyKeyRules();
    }

    public function configurationId(): string
    {
        return (string) $this->route('configuration');
    }
}
