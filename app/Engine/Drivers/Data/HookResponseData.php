<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The response to a hook as it is stored, which the program for hooks writes and reads too (rust/hooks).
 */
final class HookResponseData extends JournalData
{
    /**
     * @param  HookDecision  $decision
     * @param  bool  $isReadOnly  whether the requested shell line is proven to leave every file as it is
     * @param  Option<string>  $reason
     * @param  Option<string>  $shellCommand  the line that runs in place of the requested one
     * @param  Option<string>  $context  the lines the driver read with it
     */
    public function __construct(
        public readonly HookDecision $decision,
        public readonly bool $isReadOnly = false,
        public readonly Option $reason = new None(),
        public readonly Option $shellCommand = new None(),
        public readonly Option $context = new None(),
    ) {}

    /**
     * What is stored of the response.
     */
    public static function of(HookResponse $response): self
    {
        return self::from([
            'decision' => $response->decision,
            'isReadOnly' => $response->isReadOnly,
            'reason' => $response->reason,
            'shellCommand' => $response->shellCommand,
            'context' => $response->context,
        ]);
    }

    /**
     * The response it holds; repeated when the hook that got it is only sent again.
     */
    public function asResponse(bool $isRepeated = false): HookResponse
    {
        return new HookResponse(
            $this->decision,
            $this->reason,
            $this->shellCommand,
            $this->context,
            $isRepeated,
            $this->isReadOnly,
        );
    }
}
