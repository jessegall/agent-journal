<?php

declare(strict_types=1);

namespace Domain\Plugins\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A proposal of a plugin that cannot be made or decided.
 */
final class PluginProposalRefused extends DomainRefusal
{
    /**
     * A proposal that was decided before.
     */
    public static function decided(): self
    {
        return new self('plugin_proposal.decided', __('plugins.proposal.refused.decided'));
    }

    /**
     * A proposal whose plugin still has to be loaded.
     */
    public static function notLoaded(): self
    {
        return new self('plugin_proposal.not_loaded', __('plugins.proposal.refused.not_loaded'));
    }

    /**
     * A release the project of the agent uses already.
     */
    public static function inUse(string $version): self
    {
        return new self('plugin_proposal.in_use', __('plugins.proposal.refused.in_use', ['version' => $version]));
    }

    /**
     * An agent with too many proposals that still wait.
     */
    public static function tooMany(int $limit): self
    {
        return new self('plugin_proposal.too_many', __('plugins.proposal.refused.too_many', ['limit' => $limit]));
    }
}
