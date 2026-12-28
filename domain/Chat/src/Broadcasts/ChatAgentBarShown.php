<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\LiveValueShown;
use Domain\Chat\Data\ChatAgentBarData;
use Override;

/**
 * Sends what the bar of a chat says of its agent as the agent comes to rest.
 */
final readonly class ChatAgentBarShown extends LiveValueShown
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  ChatAgentBarData  $bar
     */
    public function __construct(array $viewerIds, string $subject, public ChatAgentBarData $bar)
    {
        parent::__construct($viewerIds, $subject, $bar);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'agentBar';
    }
}
