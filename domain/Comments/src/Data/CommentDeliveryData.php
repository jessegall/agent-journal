<?php

declare(strict_types=1);

namespace Domain\Comments\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Comments\Enums\CommentDelivery;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far a comment of the viewer has come: at which agent, and when that one read it.
 */
#[TypeScript]
final class CommentDeliveryData extends JournalData
{
    /**
     * @param  CommentDelivery  $state
     * @param  string  $agentName
     * @param  Option<string>  $readAt  none while the agent did not read it
     */
    public function __construct(
        public readonly CommentDelivery $state,
        public readonly string $agentName,
        public readonly Option $readAt,
    ) {}
}
