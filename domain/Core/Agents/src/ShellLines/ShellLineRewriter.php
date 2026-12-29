<?php

declare(strict_types=1);

namespace Domain\Core\Agents\ShellLines;

use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Contracts\LineWrapper;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\States\OnDelivery;
use App\Engine\States\ShellLineRewrite;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Generator;
use Illuminate\Container\Attributes\Scoped;

/**
 * Rewrites a shell line so its commands run inside the wrapper, which reports each segment's start and stop.
 */
#[Scoped]
final readonly class ShellLineRewriter
{
    public function __construct(
        private LineWrapper $wrapper,
        private WalkedAgentReader $agents,
        private ActorDriverReader $drivers,
    ) {}

    /**
     * The rewrite of the call's line and what is kept of it; nothing for an agent whose driver runs no rewritten line.
     * The line of a native child gets no secret filled in, and stays as it was requested when its driver may refuse it,
     * since a rewritten line always runs.
     *
     * @param  string  $actorId
     * @param  HookCall  $call
     * @param  ShellCall  $shell
     * @param  ShellLine  $line
     * @return Generator<mixed, ShellLineRewrite|OnDelivery>
     */
    public function rewrite(string $actorId, HookCall $call, ShellCall $shell, ShellLine $line): Generator
    {
        $isOfNative = $call->isNativeTool();
        $mayBeRefused = $isOfNative && ! $call->isUnrestricted();

        if ($mayBeRefused || ! $this->isUsedFor($actorId)) {
            return;
        }

        $wrapped = $this->wrapper->wrap($line, fillsSecrets: ! $isOfNative, marksLine: $call->isUnrestricted());

        if (! $wrapped->isWrapped()) {
            return;
        }

        yield new ShellLineRewrite($wrapped->source);

        $folder = $call->workingFolder();
        $segments = array_map(
            static fn (WrappedSegmentData $segment): WrappedSegmentData => $segment->withoutFolders($folder),
            $wrapped->segments,
        );

        foreach ($shell->toolCallId as $toolCallId) {
            $record = new RecordShellSegmentsCommand(
                $actorId,
                $toolCallId,
                $segments,
                $isOfNative,
            );

            yield new OnDelivery(static fn (): array => [$record]);
        }
    }

    /**
     * Whether the agent's driver runs a rewritten shell line, which its hook protocol answers.
     */
    public function isUsedFor(string $actorId): bool
    {
        return $this->agents->agentOf($actorId)
            ->flatMap($this->drivers->providerOf(...))
            ->map(static fn (AccountProvider $provider): string => $provider->hookProtocol())
            ->filter(static fn (string $protocol): bool => $protocol::runsRewrittenShellLines())
            ->isDefined();
    }
}
