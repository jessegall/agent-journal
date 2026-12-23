<?php

declare(strict_types=1);

namespace Domain\Chat\Broadcasts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Live\ViewerChannel;
use Domain\Chat\Data\ChatAgentUsageData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * What the agent of a chat has in use now, sent with the value itself, so an open page requests nothing.
 */
final readonly class ChatAgentUsageShown implements ShouldBroadcastNow, ShouldRescue
{
    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject
     * @param  Option<ChatAgentUsageData>  $usage
     */
    public function __construct(public array $viewerIds, public string $subject, public Option $usage = new None()) {}

    /**
     * {@inheritDoc}
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->viewerIds);
    }

    /**
     * The name a page showing the usage of the subject's agent listens for.
     */
    public static function nameAt(string $subject): string
    {
        return 'ChatAgentUsageShown@'.$subject;
    }

    /**
     * The broadcast name for this chat.
     */
    public function broadcastAs(): string
    {
        return self::nameAt($this->subject);
    }

    /**
     * The live property value, including null while nothing is reported.
     *
     * @return array{__inertia: array{props: array{agentUsage: mixed}}}
     */
    public function broadcastWith(): array
    {
        return ['__inertia' => ['props' => ['agentUsage' => Option::plainValueOf($this->usage)]]];
    }
}
