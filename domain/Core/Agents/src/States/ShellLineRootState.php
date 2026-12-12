<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
use App\Engine\Shell\Wrapping\LineWrapper;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\RootState;
use App\Engine\States\Attributes\StateType;
use App\Engine\States\Enums\HookType;
use App\Engine\States\ShellLineRewrite;
use Domain\Core\Actors\Models\Actor;

/**
 * Has each shell line an agent asks to run go through the segment wrapper, so every segment's start and stop reach
 * the journal.
 */
#[RootState(Actor::class)]
#[StateType('agents.shell_line')]
final class ShellLineRootState extends ActorState
{
    public function __construct(private readonly LineWrapper $wrapper) {}

    // ----------[ Hooks ]----------

    /**
     * Rewrites a requested shell line so each segment that runs a program runs inside the wrapper, and keeps those
     * segments.
     *
     * @return iterable<ShellLineRewrite|CreateShellSegmentsCommand>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        foreach ($call->shellCall as $shell) {
            yield from $this->wrapped($shell);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The rewrite of a shell call's line and the command that keeps its segments; nothing when no segment is wrapped.
     *
     * @return iterable<ShellLineRewrite|CreateShellSegmentsCommand>
     */
    private function wrapped(ShellCall $shell): iterable
    {
        $wrapped = $this->wrapper->wrapCommand($shell->command);

        if (! $wrapped->isWrapped()) {
            return;
        }

        yield new ShellLineRewrite($wrapped->source);

        yield new CreateShellSegmentsCommand(
            $this->actorId,
            $shell->toolCallId,
            $shell->command,
            $wrapped->source,
            $wrapped->segments,
        );
    }
}
