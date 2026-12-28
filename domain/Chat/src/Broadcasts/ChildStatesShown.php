<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Http\Live\LiveValueShown;
use Domain\Chat\Data\StartedAgentStateData;
use Override;

/**
 * Sends how the child agents are doing that the agent of the chat wrote with last.
 */
final readonly class ChildStatesShown extends LiveValueShown
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  list<StartedAgentStateData>  $states
     */
    public function __construct(array $viewerIds, string $subject, public array $states)
    {
        parent::__construct($viewerIds, $subject, $states);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'childStates';
    }
}
