<?php

declare(strict_types=1);

namespace App\Http\Requests\Sharing;

use App\Http\Requests\Concerns\ParsesIdempotencyKey;
use App\Http\Requests\Sharing\Concerns\ParsesConfirmedPreview;
use App\Http\Requests\Sharing\Concerns\ParsesShareId;
use App\Sharing\Commands\RefreshShareScope\RefreshShareScopeCommand;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner replaces the members of the share the route names with a saved preview's selection, under the
 * Idempotency-Key header.
 *
 * @deprecated
 */
#[Scoped]
final class RefreshShareScopeRequest extends FormRequest
{
    use ParsesConfirmedPreview;
    use ParsesIdempotencyKey;
    use ParsesShareId;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $confirmedPreviewRules = $this->confirmedPreviewRules();
        $idempotencyKeyRules = $this->idempotencyKeyRules();

        return [
            ...$confirmedPreviewRules,
            ...$idempotencyKeyRules,
        ];
    }

    public function command(): RefreshShareScopeCommand
    {
        return new RefreshShareScopeCommand(
            $this->shareId(),
            $this->previewId(),
            $this->previewDigest(),
            $this->requestKey(),
        );
    }
}
