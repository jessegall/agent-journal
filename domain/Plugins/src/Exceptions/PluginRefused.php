<?php

declare(strict_types=1);

namespace Domain\Plugins\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a plugin, its releases or its projects is refused.
 */
final class PluginRefused extends DomainRefusal
{
    /**
     * The refusal for anyone but an owner of the journal, who alone approves a release or switches a plugin on.
     */
    public static function notOwner(): self
    {
        return new self('plugin.not_owner', __('plugins.refused.not_owner'));
    }

    /**
     * The refusal for an approval of another copy than the one reviewed.
     */
    public static function digestChanged(string $version): self
    {
        return new self('plugin.digest_changed', __('plugins.refused.digest_changed', ['version' => $version]));
    }

    /**
     * The refusal for approving a release a second time.
     */
    public static function alreadyApproved(string $version): self
    {
        return new self('plugin.already_approved', __('plugins.refused.already_approved', ['version' => $version]));
    }
}
