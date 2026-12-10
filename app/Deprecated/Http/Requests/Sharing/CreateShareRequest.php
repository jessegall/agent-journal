<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Concerns\ParsesIdempotencyKey;
use App\Deprecated\Http\Requests\Sharing\Concerns\ParsesConfirmedPreview;
use App\Deprecated\Sharing\Commands\CreateShare\CreateShareCommand;
use App\Deprecated\Sharing\Support\Share\ShareDuration;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner confirms a saved preview into a share, for a number of minutes or the standard seven days, under the
 * Idempotency-Key header.
 *
 * @deprecated
 */
#[Scoped]
final class CreateShareRequest extends FormRequest
{
    use ParsesConfirmedPreview;
    use ParsesIdempotencyKey;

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
            'minutes' => [
                'nullable',
                'integer',
            ],
        ];
    }

    public function command(): CreateShareCommand
    {
        return new CreateShareCommand(
            $this->previewId(),
            $this->previewDigest(),
            $this->minutesUntilExpiry(),
            $this->requestKey(),
        );
    }

    /**
     * The minutes asked for, or seven days when the owner named none; the command checks the bounds.
     */
    private function minutesUntilExpiry(): int
    {
        return $this->integer('minutes', ShareDuration::STANDARD_MINUTES);
    }
}
