<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when an agent cannot propose an integration, or a proposal can no longer be decided.
 */
final class IntegrationProposalRefused extends DomainRefusal
{
    /**
     * The owner of the journal lets no agent propose.
     */
    public static function switchedOff(): self
    {
        return new self('integration_proposal.switched_off', __('integrations.proposal_refused.switched_off'));
    }

    /**
     * An agent whose work is shown in no chat of a user.
     */
    public static function withoutUser(): self
    {
        return new self('integration_proposal.no_user', __('integrations.proposal_refused.no_user'));
    }

    /**
     * A text with something that looks like a key.
     */
    public static function holdsKey(): self
    {
        return new self('integration_proposal.key', __('integrations.proposal_refused.key'));
    }

    /**
     * A new integration without a spec.
     */
    public static function withoutService(): self
    {
        return new self('integration_proposal.no_service', __('integrations.proposal_refused.no_service'));
    }

    /**
     * An address to read later, given with a description, a change or a second address.
     */
    public static function addressNotAlone(): self
    {
        return new self('proposal.address_not_alone', __('integrations.proposal_refused.address_not_alone'));
    }

    /**
     * An integration to change that the user has not, or that the agent does not reach.
     */
    public static function unknownIntegration(): self
    {
        return new self('integration_proposal.integration', __('integrations.proposal_refused.integration'));
    }

    /**
     * A spec for an integration whose actions are the tools of an MCP server.
     */
    public static function otherSource(): self
    {
        return new self('integration_proposal.source', __('integrations.proposal_refused.source'));
    }

    /**
     * A change after which the integration is what it was.
     */
    public static function withoutChange(): self
    {
        return new self('integration_proposal.no_change', __('integrations.proposal_refused.no_change'));
    }

    /**
     * A spec of more bytes than an agent may send.
     */
    public static function tooLarge(): self
    {
        return new self('integration_proposal.size', __('integrations.proposal_refused.size'));
    }

    /**
     * Actions that were named and stand nowhere in the spec.
     *
     * @param  list<string>  $keys
     * @return self
     */
    public static function unknownActions(array $keys): self
    {
        $named = ['keys' => implode(', ', $keys)];

        return new self(
            'integration_proposal.unknown_actions',
            __('integrations.proposal_refused.unknown_actions', $named),
        );
    }

    /**
     * Actions to take away that the integration has not.
     *
     * @param  list<string>  $keys
     * @return self
     */
    public static function unknownRemovedActions(array $keys): self
    {
        $named = ['keys' => implode(', ', $keys)];

        return new self(
            'integration_proposal.unknown_removed',
            __('integrations.proposal_refused.unknown_removed', $named),
        );
    }

    /**
     * A spec without one action the journal can do.
     *
     * @param  list<string>  $reasons  why each action was left out
     * @return self
     */
    public static function withoutActions(array $reasons): self
    {
        return new self(
            'integration_proposal.actions',
            trim(__('integrations.proposal_refused.actions', ['reasons' => implode(' ', $reasons)])),
        );
    }

    /**
     * A proposal that was decided, ran out or made place for a newer one.
     */
    public static function ended(): self
    {
        return new self('integration_proposal.ended', __('integrations.proposal_refused.ended'));
    }
}
