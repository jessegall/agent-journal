<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Access\Dtos\AccessAdmissionResultRefusal;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * The committed shell admission denial returned before a run can start.
 *
 * @deprecated
 */
final class ProcessRefusalData extends Data
{
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        #[Ulid]
        public readonly string|null $requestId = null,
    ) {}

    public static function fromAdmissionRefusal(AccessAdmissionResultRefusal $refusal, AgentTextRenderer $texts): self
    {
        return self::from([
            'code' => $refusal->code->value,
            'message' => $texts->render($refusal->message()),
            'requestId' => $refusal->requestId,
        ]);
    }
}
