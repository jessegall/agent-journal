<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A refusal to let an agent start a chat.
 */
final class ChatStartRefused extends DomainRefusal
{
    /**
     * The refusal for an agent that works in no chat with a user, such as a child agent.
     */
    public static function withoutUser(): self
    {
        return new self('chat_start.without_user', __('chat.chat_start_refused.without_user'));
    }

    /**
     * The refusal for an agent signed in on the user's own machine, when the journal holds no account of its provider.
     */
    public static function withoutHeldAccount(string $provider): self
    {
        return new self(
            'chat_start.without_held_account',
            __('chat.chat_start_refused.without_held_account', ['provider' => $provider]),
        );
    }

    /**
     * The refusal for a project that does not exist or whose files are not ready.
     */
    public static function unknownProject(): self
    {
        return new self('chat_start.unknown_project', __('chat.chat_start_refused.unknown_project'));
    }

    /**
     * The journal has no provider that can prepare a chat on a machine.
     */
    public static function machinesUnavailable(): self
    {
        return new self('chat_start.machines_unavailable', __('chat.chat_start_refused.machines_unavailable'), 'machine');
    }

    /**
     * A machine needs a project repository to make its copy.
     */
    public static function machineNeedsProject(): self
    {
        return new self('chat_start.machine_needs_project', __('chat.chat_start_refused.machine_needs_project'), 'machine');
    }

    /**
     * The refusal for a folder that is not on a machine of the user.
     */
    public static function unknownFolder(): self
    {
        return new self('chat_start.unknown_folder', __('chat.chat_start_refused.unknown_folder'), 'folder');
    }

    /**
     * A separate copy needs a project to copy.
     */
    public static function worktreeNeedsProject(): self
    {
        return new self('chat_start.worktree_needs_project', __('chat.chat_start_refused.worktree_needs_project'));
    }

    /**
     * A Git worktree prepared by the journal needs a server agent.
     */
    public static function worktreeNeedsServer(): self
    {
        return new self('chat_start.worktree_needs_server', __('chat.chat_start_refused.worktree_needs_server'));
    }

    /**
     * The refusal for a key that started a chat with other choices before.
     */
    public static function keyReused(): self
    {
        return new self('chat_start.key_reused', __('chat.chat_start_refused.key_reused'));
    }

    /**
     * The refusal for a request sent again whose chat was deleted, or left by its user.
     */
    public static function chatGone(): self
    {
        return new self('chat_start.chat_gone', __('chat.chat_start_refused.chat_gone'));
    }

    /**
     * The refusal for a choice nobody offers, as its part of the journal is off.
     */
    public static function unknownChoice(string $key): self
    {
        return new self('chat_start.unknown_choice', __('chat.chat_start_refused.unknown_choice', ['choice' => $key]));
    }
}
