<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

use App\Actors\Contracts\AgentTextRenderer;
use App\Drivers\Hooks\DriverCapability;
use App\Drivers\Hooks\DriverReply;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\Enums\HookEvent;
use App\Drivers\Hooks\GuardedFileCheck;
use App\States\HookReply;
use App\Support\Inputs\Data\DriverToolInput;
use App\Support\Inputs\Data\HookIdentity;

/**
 * Turns the journal's final answer into one driver's native reply. An adapter maps only the hooks its capabilities
 * list.
 */
interface DriverAdapter
{
    /**
     * The key of the native hook protocol this adapter reads, which every driver registration of it names.
     */
    public static function hookProtocol(): string;

    /**
     * The native hook events this adapter maps, which a driver's isolated settings register.
     *
     * @return list<string>
     */
    public static function nativeEvents(): array;

    /**
     * The driver's own tools that start or reach another agent; they are always denied, since only the journal's
     * subagents and workers are ever started.
     *
     * @return list<string>
     */
    public static function nativeChildTools(): array;

    /**
     * What the driver's hooks support, such as rewriting a command.
     */
    public function capabilities(): DriverCapability;

    /**
     * The allow rules that let the driver call the journal's own MCP tools without a native prompt: the literal
     * journal server prefix and never a wildcard for another server.
     *
     * @return list<string>
     */
    public function journalToolRules(): array;

    /**
     * The command the driver's isolated settings run at the hook moment: the relay with its protocol and the moment.
     */
    public function hookCommand(HookEvent $moment): string;

    /**
     * Whether a transcript file name is that of the native session.
     */
    public function namesTranscriptOf(string $fileName, string $nativeId): bool;

    /**
     * Whether the driver saves a native session's large tool outputs in a folder named for it beside its transcript.
     */
    public function hasOutputsBesideTranscript(): bool;

    /**
     * Reads one native hook payload into a call the journal answers or lets through, refusing what it does not map.
     */
    public function callFor(HookPayload $hookInput, HookIdentity $hook): DriverCall;

    /**
     * The adapter with the guard that checks the files the driver writes.
     */
    public function withFileGuard(GuardedFileCheck $files): self;

    /**
     * The reply to the driver's shell hook, from the answer and the input the agent sent.
     */
    public function renderShell(HookReply $reply, DriverToolInput $original, AgentTextRenderer $texts): DriverReply;

    /**
     * The reply to the driver's stop hook, from the answer.
     */
    public function renderStop(HookReply $reply, AgentTextRenderer $texts): DriverReply;
}
