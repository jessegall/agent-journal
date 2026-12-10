<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude\Dtos;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;

/**
 * Claude Code's reply to a control request the journal wrote, such as its handshake or an interrupt.
 *
 * @deprecated
 */
final class ClaudeControlReply extends Dto
{
    public function __construct(
        public readonly string $subtype,
        #[MapInputName('request_id')]
        public readonly string $requestId,
    ) {}

    /**
     * Whether this is the successful reply to the request.
     */
    public function isSuccessOf(string $requestId): bool
    {
        return $this->subtype === 'success' && $this->requestId === $requestId;
    }
}
