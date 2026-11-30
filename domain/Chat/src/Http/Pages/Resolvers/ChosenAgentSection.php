<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Resolvers;

use Domain\Chat\Http\Pages\Chats\Partials\ChosenAgent;

use App\Declarations\SlotContext;
use App\Navigation\Contracts\SectionResolver;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\HomeAgent;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Http\Requests\ConversationRequest;
use Domain\Chat\Support\AgentList;
use Spatie\LaravelData\Optional;

/**
 * Home's agent bar: the first page of the agents the user can see and the one the page chose (the main agent unless
 * the query's agent names another) with its state and actions. An agent out of sight is refused like a missing one.
 */
final readonly class ChosenAgentSection implements SectionResolver
{
    public function __construct(
        private ConversationRequest $request,
        private AgentDirectory $agents,
        private AgentList $listing,
    ) {}

    public function read(SlotContext $context): ChosenAgent
    {
        return ChosenAgent::from(['key' => 'chosen-agent', 'props' => $this->content()]);
    }

    private function content(): ChatData
    {
        $main = $this->agents->mainAgentId();
        $chosen = $this->request->chosenAgent()->orElse($main)->map($this->agents->visibleAgent(...));

        $page = $this->listing->firstPageWith(
            $chosen->map(fn (HomeAgent $agent) => [$agent->agentId])->getOrElse([]),
        );

        return ChatData::build()
            ->agents($page->agents)
            ->nextAgents($page->next)
            ->isSetupRequired($main->isEmpty())
            ->mainAgentId($main->getOrElse(Optional::create()))
            ->selectedAgentId(
                $chosen
                    ->map(fn (HomeAgent $agent) => $agent->agentId)
                    ->getOrElse(Optional::create()),
            )
            ->finish();
    }
}
