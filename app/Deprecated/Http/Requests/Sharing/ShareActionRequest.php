<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Concerns\ParsesIdempotencyKey;
use App\Deprecated\Http\Requests\Sharing\Concerns\ParsesShareId;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner retries or revokes the share the route names, under the Idempotency-Key header.
 *
 * @deprecated
 */
#[Scoped]
final class ShareActionRequest extends FormRequest
{
    use ParsesIdempotencyKey;
    use ParsesShareId;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return $this->idempotencyKeyRules();
    }
}
