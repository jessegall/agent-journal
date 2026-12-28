<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Scripts\Language\ScriptSyntaxError;

/**
 * A script refused, with the refusal code a caller answers by.
 */
final class ScriptRefused extends DomainRefusal
{
    /**
     * The refusal for a source with mistakes, naming each on a line of its own.
     *
     * @param  non-empty-list<ScriptSyntaxError>  $problems
     * @return self
     */
    public static function syntax(array $problems): self
    {
        $messages = array_map(static fn (ScriptSyntaxError $problem): string => $problem->getMessage(), $problems);

        return new self('script.syntax', implode("\n", $messages), 'source');
    }

    /**
     * The refusal for a shared store the script gives another type than a saved script does.
     */
    public static function sharedStoreType(string $store, string $script): self
    {
        return new self('script.shared_store_type', __('scripts.refused.shared_store_type', [
            'store' => $store,
            'script' => $script,
        ]), 'source');
    }

    /**
     * The refusal for a script of a record whose kind no enabled domain registers.
     */
    public static function unknownBinding(): self
    {
        return new self('script.unknown_binding', __('scripts.refused.unknown_binding'), 'binding');
    }

    /**
     * The refusal for an agent that approves a script.
     */
    public static function onlyUsersApprove(): self
    {
        return new self('script.only_users_approve', __('scripts.refused.only_users_approve'));
    }

    /**
     * The refusal for a save over a version saved after the writer started.
     */
    public static function changedSince(): self
    {
        return new self('script.changed_since', __('scripts.refused.changed_since'), 'source');
    }

    /**
     * A newer version was saved after the user saw the one they approve.
     */
    public static function changedBeforeApproval(): self
    {
        return new self('script.changed_before_approval', __('scripts.refused.changed_before_approval'));
    }
}
