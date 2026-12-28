<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Live\LiveValueShown;
use Domain\Chat\Data\ChatAgentTextData;
use Override;

/**
 * Sends what the chat's agent is writing or thinking now; nothing once its turn ended.
 */
final readonly class ChatAgentTextShown extends LiveValueShown
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  Option<ChatAgentTextData>  $text
     */
    public function __construct(array $viewerIds, string $subject, public Option $text = new None())
    {
        parent::__construct($viewerIds, $subject, Option::plainValueOf($text));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function valueName(): string
    {
        return 'agentText';
    }
}
