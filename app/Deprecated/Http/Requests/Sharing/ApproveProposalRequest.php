<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Sharing;

use App\Deprecated\Http\Requests\Concerns\ParsesIdempotencyKey;
use App\Deprecated\Http\Requests\Sharing\Concerns\ParsesConfirmedPreview;
use App\Deprecated\Http\Requests\Sharing\Concerns\ParsesShareId;
use App\Deprecated\Sharing\Commands\ApproveShareRequest\ApproveShareRequestCommand;
use App\Deprecated\Sharing\Support\Share\ShareDuration;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner approves the proposal the route names from a saved preview of its record, under the Idempotency-Key
 * header.
 *
 * @deprecated
 */
#[Scoped]
final class ApproveProposalRequest extends FormRequest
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
            'minutes' => [
                'nullable',
                'integer',
            ],
        ];
    }

    public function command(): ApproveShareRequestCommand
    {
        return new ApproveShareRequestCommand(
            $this->shareId(),
            $this->previewId(),
            $this->previewDigest(),
            $this->minutesUntilExpiry(),
            $this->requestKey(),
        );
    }

    private function minutesUntilExpiry(): int
    {
        return $this->integer('minutes', ShareDuration::STANDARD_MINUTES);
    }
}
