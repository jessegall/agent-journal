<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRunHookCall;

/**
 * The turn a reply ends: its run, the hook call that closed it when one did, and whether the reply is written only
 * when it answers a question the turn was shown.
 */
final class TurnReply extends JournalDto
{
    /**
     * @param  RunOrigin  $origin
     * @param  string  $turnId
     * @param  Option<DriverRunHookCall>  $closingHook
     * @param  bool  $requiresQuestion  whether no reply is written when the turn was shown no question
     */
    public function __construct(
        public readonly RunOrigin $origin,
        #[ExternalId('the driver')]
        public readonly string $turnId,
        public readonly Option $closingHook,
        public readonly bool $requiresQuestion,
    ) {}

    /**
     * The run and turn in which the questions the reply answers were shown.
     */
    public function presentation(): TurnPresentation
    {
        return new TurnPresentation($this->origin, $this->turnId);
    }
}
