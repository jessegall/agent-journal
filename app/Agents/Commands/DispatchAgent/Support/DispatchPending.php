<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchAgent\Support;

use App\Agents\Contracts\DispatchAnswer;
use App\Values\ProjectOwner;

/**
 * A subagent asked for on another project, waiting for its owner: the request the owner approves or declines, and the
 * digest of exactly what was asked.
 */
final readonly class DispatchPending implements DispatchAnswer
{
    public function __construct(
        public string $requestId,
        public string $digest,
        private ProjectOwner $parentOwner,
    ) {}

    public function fields(): array
    {
        $fields = [
            'status' => 'waiting_for_owner_approval',
            'dispatch_request_id' => $this->requestId,
        ];

        if ($this->parentOwner->isGlobal()) {
            $fields['message'] = 'The subagent cannot send messages back to you.';
        }

        return $fields;
    }
}
