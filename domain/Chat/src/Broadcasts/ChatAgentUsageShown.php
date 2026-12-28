<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Live\LiveValueShown;
use Domain\Chat\Data\ChatAgentUsageData;
use Override;

/**
 * What the agent of a chat has in use now, sent with the value itself, so an open page requests nothing.
 */
final readonly class ChatAgentUsageShown extends LiveValueShown
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  Option<ChatAgentUsageData>  $usage
     */
    public function __construct(array $viewerIds, string $subject, public Option $usage = new None())
    {
        parent::__construct($viewerIds, $subject, Option::plainValueOf($usage));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'agentUsage';
    }
}
