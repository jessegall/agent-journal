<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Drivers\Exceptions\InvalidObservationReply;
use App\Deprecated\Drivers\Exceptions\InvalidShellReply;
use App\Deprecated\Drivers\Exceptions\InvalidStopReply;
use App\Deprecated\Drivers\Hooks\Data\BlockBody;
use App\Deprecated\Drivers\Hooks\Data\ContextBody;
use App\Deprecated\Drivers\Hooks\Data\PreToolBody;
use App\Deprecated\Drivers\Hooks\Data\PreToolOutput;
use App\Deprecated\Drivers\Hooks\Enums\DriverPermission;
use App\Deprecated\Drivers\Hooks\Enums\DriverStopDecision;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Hooks\Enums\RewriteSupport;
use App\Deprecated\Drivers\Hooks\Enums\ToolAllowance;
use App\Deprecated\States\HookReply;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;
use App\Deprecated\Drivers\Hooks\DriverReply;

/**
 * The reply shapes Claude Code and Codex share for a pre-tool call and a stop. Shapes only: the walk already decided.
 *
 * @deprecated
 */
final class DriverReplyShape
{
    /**
     * The reply to a tool call the journal admitted: the driver runs it without asking a user, told so as it takes it.
     *
     * @param  list<string>  $context
     */
    public static function allowTool(array $context, ToolAllowance $allowance): DriverReply
    {
        $preToolBody = PreToolBody::from(['hookSpecificOutput' => [
            ...$allowance->decisionFields(),
            'additionalContext' => PreToolOutput::contextText($context),
        ]]);

        return DriverReply::json($preToolBody);
    }

    /**
     * The reply to a tool call nobody judged, as while the journal is away: no decision, so the driver's own
     * permission rules decide it.
     */
    public static function undecidedTool(): DriverReply
    {
        return DriverReply::json(PreToolBody::from(['hookSpecificOutput' => []]));
    }

    /**
     * @param  list<string>  $context
     */
    public static function denyTool(string $reason, array $context): DriverReply
    {
        $preToolBody = PreToolBody::from(['hookSpecificOutput' => [
            'permissionDecision' => DriverPermission::Deny,
            'permissionDecisionReason' => $reason,
            'additionalContext' => PreToolOutput::contextText($context),
        ]]);

        return DriverReply::json($preToolBody);
    }

    /**
     * @param  array<string, mixed>  $updatedInput
     * @param  list<string>  $context
     */
    public static function rewriteTool(array $updatedInput, array $context): DriverReply
    {
        $preToolBody = PreToolBody::from(['hookSpecificOutput' => [
            'permissionDecision' => DriverPermission::Allow,
            'additionalContext' => PreToolOutput::contextText($context),
            'updatedInput' => $updatedInput,
        ]]);

        return DriverReply::json($preToolBody);
    }

    /**
     * The reply to a shell command after the walk and any rewrite check are done.
     */
    public static function shell(
        HookReply $reply,
        DriverToolInput $original,
        RewriteSupport $rewrites,
        ToolAllowance $allowance,
        AgentTextRenderer $texts,
    ): DriverReply {
        $type = $reply->decision->replyType();

        return match ($type) {
            ReplyType::Allow => self::allowTool($reply->shownContext($texts), $allowance),
            ReplyType::Deny => self::refusedTool($reply, $texts),
            ReplyType::Rewrite => self::rewrite($rewrites, $reply, $original, $texts),
            ReplyType::Delegate => throw InvalidShellReply::forReply($type->value),
        };
    }

    /**
     * A rewrite the driver takes without approval runs the replacement line; one that needs approval is refused.
     */
    private static function rewrite(
        RewriteSupport $rewrites,
        HookReply $reply,
        DriverToolInput $original,
        AgentTextRenderer $texts,
    ): DriverReply {
        return match ($rewrites) {
            RewriteSupport::WithoutApproval => self::rewrittenTool($reply, $original, $texts),
            RewriteSupport::NeedsApproval => self::refusedRewrite($reply, $texts),
        };
    }

    private static function refusedTool(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        $reason = $texts->render($reply->decision->refusalReason());

        return self::denyTool($reason, $reply->shownContext($texts));
    }

    private static function rewrittenTool(
        HookReply $reply,
        DriverToolInput $original,
        AgentTextRenderer $texts,
    ): DriverReply {
        $rewritten = $original->withCommand($reply->decision->replacementLine());

        return self::rewriteTool($rewritten, $reply->shownContext($texts));
    }

    private static function refusedRewrite(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        $text = AgentText::of('core.drivers.rewrite_refused', ['line' => $reply->decision->replacementLine()]);

        return self::denyTool($texts->render($text), $reply->shownContext($texts));
    }

    /**
     * The reply that blocks a stop or a prompt for the reason given.
     */
    private static function blocked(string $reason): DriverReply
    {
        return DriverReply::json(BlockBody::from(['decision' => DriverStopDecision::Block, 'reason' => $reason]));
    }

    private static function stopReasonOf(HookReply $reply, AgentTextRenderer $texts): string
    {
        return implode("\n", [$texts->render($reply->decision->refusalReason()), ...$reply->shownContext($texts)]);
    }

    public static function stop(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        $type = $reply->decision->replyType();

        return match ($type) {
            ReplyType::Deny => self::blocked(self::stopReasonOf($reply, $texts)),
            ReplyType::Allow => DriverReply::emptyObject(),
            ReplyType::Delegate, ReplyType::Rewrite => throw InvalidStopReply::forReply($type->value),
        };
    }

    /**
     * The reply to a prompt: a denial blocks the prompt with its reason, an allow passes any context on.
     */
    public static function prompt(HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        $type = $reply->decision->replyType();

        return match ($type) {
            ReplyType::Deny => self::blocked($texts->render($reply->decision->refusalReason())),
            ReplyType::Allow => self::observation(HookEvent::UserPromptSubmit, $reply, $texts),
            ReplyType::Delegate, ReplyType::Rewrite => throw InvalidObservationReply::forReply($type->value),
        };
    }

    /**
     * The reply to a hook that only reports: the context for the agent to read, or an empty object when there is none
     * or nobody reads on after the event.
     */
    public static function observation(HookEvent $event, HookReply $reply, AgentTextRenderer $texts): DriverReply
    {
        $type = $reply->decision->replyType();

        if ($type !== ReplyType::Allow) {
            throw InvalidObservationReply::forReply($type->value);
        }

        if (self::hasNoReadableContext($reply, $texts, $event)) {
            return DriverReply::emptyObject();
        }

        $contextBody = ContextBody::from(['hookSpecificOutput' => [
            'hookEventName' => $event->value,
            'additionalContext' => implode("\n", $reply->shownContext($texts)),
        ]]);

        return DriverReply::json($contextBody);
    }

    private static function hasNoReadableContext(
        HookReply $reply,
        AgentTextRenderer $texts,
        HookEvent $event,
    ): bool {
        return $reply->shownContext($texts) === [] || ! $event->hasReaderAfterIt();
    }
}
