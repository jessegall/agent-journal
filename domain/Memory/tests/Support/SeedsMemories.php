<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Mcp\JournalServer;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Data\UpdateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Domain\Memory\Resources\MemoryResource;

/**
 * Seeds memories, of the signed-in actor and of an agent.
 */
trait SeedsMemories
{
    /**
     * A new memory of the signed-in actor.
     */
    private function memory(): MemoryResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
        );
    }

    /**
     * An agent of the signed-in actor.
     */
    private function agent(): Actor
    {
        $this->actor();

        return $this->agentActor();
    }

    /**
     * A new memory of the agent.
     */
    private function remember(Actor $agent, string $text, int $weight): MemoryResource
    {
        return $this->asActor(
            $agent,
            fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: $text, weight: $weight))),
        );
    }

    /**
     * A new memory of the agent that never fades.
     */
    private function rememberPermanently(Actor $agent, string $text): void
    {
        $memory = $this->remember($agent, $text, 5);

        $this->asActor(
            $agent,
            fn () => $this->dispatch(
                new UpdateMemoryCommand($memory->id, UpdateMemoryData::new(status: MemoryStatus::Permanent)),
            ),
        );
    }

    /**
     * Saves so many permanent memories of the signed-in actor through memories_create, each answered as the agent sees it.
     */
    private function savePermanentThroughTool(int $count): void
    {
        for ($number = 1; $number <= $count; $number++) {
            JournalServer::tool(CreateMemoryTool::class, [
                'text' => "Permanent memory {$number}.",
                'weight' => 9,
                'permanent' => true,
            ])->assertHasNoErrors();
        }
    }

    /**
     * The line an agent is asked with once it keeps this many permanent memories.
     */
    private function reviewLine(int $count): string
    {
        return __('memory.prompts.review_permanent', ['count' => $count]);
    }

    /**
     * The answer the agent's driver gets when it reports the event.
     *
     * @param  Actor  $agent
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function hook(Actor $agent, string $event, array $payload = []): HookResponse
    {
        $call = new HookCall(
            $event,
            $payload,
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
