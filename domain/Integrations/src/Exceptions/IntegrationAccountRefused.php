<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\Exceptions\TransportFailure;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Secrets\Exceptions\SecretServiceUnreachable;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Support\GithubSignInLine;
use Throwable;

/**
 * Thrown when a change to an integration account is refused.
 */
final class IntegrationAccountRefused extends DomainRefusal
{
    /**
     * The refusal for an actor that already holds an account with the service.
     */
    public static function alreadyExists(string $provider, Throwable $cause): self
    {
        $message = __('integrations.account_refused.already_exists', ['provider' => $provider]);

        return new self('integration.already_exists', $message, previous: $cause);
    }

    /**
     * The refusal for a code that is wrong, spent or past its time.
     */
    public static function codeRefused(): self
    {
        return new self('integration.code_refused', __('integrations.account_refused.code_refused'), 'code');
    }

    /**
     * The refusal for an account that is not connected yet.
     */
    public static function notConnected(int $number): self
    {
        return new self('integration.not_connected', __('integrations.account_refused.not_connected', [
            'number' => $number,
        ]));
    }

    /**
     * Refuses an account whose service no checked service file offers now, or offers with another sign-in.
     */
    public static function unavailable(): self
    {
        return new self('integration.unavailable', __('integrations.account_refused.unavailable'));
    }

    /**
     * An account that cannot be read yet, with what to do about it.
     */
    public static function notReady(IntegrationReadiness $readiness): self
    {
        return new self('integration.not_ready', __("integrations.not_ready.{$readiness->value}"));
    }

    /**
     * No account of the service for the actor.
     */
    public static function missing(string $provider): self
    {
        return new self('integration.missing', __('integrations.not_ready.missing', ['provider' => $provider]));
    }

    /**
     * A connected service that another chat whose message reached the turn does not allow.
     */
    public static function serviceHeldBack(string $service): self
    {
        return new self('integration.held_back', __('integrations.account_refused.service_held_back', [
            'service' => $service,
        ]));
    }

    /**
     * A connected service that the chat opens for chosen repositories alone, so its lists stay closed.
     */
    public static function chosenOnly(string $service): self
    {
        return new self('integration.chosen_only', __('integrations.account_refused.chosen_only', [
            'service' => $service,
        ]));
    }

    /**
     * A connected service while no chat of its user counts for the turn.
     */
    public static function noUserChat(string $service): self
    {
        return new self('integration.no_user_chat', __('integrations.account_refused.no_user_chat', [
            'service' => $service,
        ]));
    }

    /**
     * What the account may read changed since its approval page was shown.
     */
    public static function approvalChanged(): self
    {
        return new self('integration.approval_changed', __('integrations.account_refused.approval_changed'));
    }

    /**
     * A token of another identity at the service than the account's own.
     */
    public static function wrongIdentity(string $provider, string $login): self
    {
        $message = __('integrations.account_refused.other_identity', [
            'provider' => $provider,
            'login' => $login,
        ]);

        return new self('integration.other_identity', $message, 'token');
    }

    /**
     * A token the service does not accept.
     */
    public static function tokenRefused(string $provider): self
    {
        return new self(
            'integration.token_refused',
            __('integrations.account_refused.token_refused', ['provider' => $provider]),
            'token',
        );
    }

    /**
     * The GitHub account of a project that cannot fetch its repository.
     */
    public static function cannotRead(string $account, string $repository): self
    {
        return new self('integration.cannot_read', __('integrations.account_refused.cannot_read', [
            'account' => $account,
            'repository' => $repository,
        ]));
    }

    /**
     * The GitHub account of a project that cannot push to its repository.
     */
    public static function cannotPush(string $account, string $repository): self
    {
        return new self('integration.cannot_push', __('integrations.account_refused.cannot_push', [
            'account' => $account,
            'repository' => $repository,
        ]));
    }

    /**
     * Refuses Git an account that is off in the chat, as in one with more than one user where nobody turned it on.
     */
    public static function notChosen(string $service = GithubSignInLine::SERVICE_NAME): self
    {
        return new self('integration.not_chosen', __('integrations.account_refused.not_chosen', [
            'service' => $service,
        ]));
    }

    /**
     * Refuses every key of a service an owner turned off for the whole journal.
     */
    public static function serviceOff(string $service): self
    {
        return new self('integration.service_off', __('integrations.account_refused.service_off', [
            'service' => $service,
        ]));
    }

    /**
     * Refuses a repository that a project reaches with the account of somebody who did not give it for this chat.
     */
    public static function needsAccountOf(string $name, string $repository): self
    {
        return new self('integration.needs_account', __('integrations.account_refused.needs_account', [
            'name' => $name,
            'repository' => $repository,
        ]));
    }

    /**
     * Refuses an account that is not on the list of services of the agent.
     */
    public static function notOnList(string $service): self
    {
        return new self('integration.not_on_list', __('integrations.account_refused.not_on_list', [
            'service' => $service,
        ]));
    }

    /**
     * Refuses to set the services of an agent for who does not stand above it.
     */
    public static function limitNotYours(): self
    {
        return new self('integration.limit_not_yours', __('integrations.account_refused.limit_not_yours'));
    }

    /**
     * Refuses a list for an agent that runs inside the program of another, whose key it uses.
     */
    public static function limitNative(): self
    {
        return new self('integration.limit_native', __('integrations.account_refused.limit_native'));
    }

    /**
     * Refuses an access that the service of the account does not take.
     *
     * @param  string  $service
     * @param  list<ChatAccountAccess>  $taken
     * @return self
     */
    public static function limitAccess(string $service, array $taken): self
    {
        $values = array_map(static fn (ChatAccountAccess $access): string => $access->value, $taken);

        return new self('integration.limit_access', __('integrations.account_refused.limit_access', [
            'service' => $service,
            'values' => implode(', ', $values),
        ]));
    }

    /**
     * Refuses a repository the chat does not open, whether it exists or not.
     */
    public static function notListed(string $repository): self
    {
        return new self('integration.not_listed', __('integrations.account_refused.not_listed', [
            'repository' => $repository,
        ]));
    }

    /**
     * Refuses the ids of records in a repository the chat does not open, whether they are there or not.
     */
    public static function recordsNotListed(): self
    {
        return new self('integration.records_not_listed', __('integrations.account_refused.records_not_listed'));
    }

    /**
     * Refuses a request to GitHub that cannot be read whole.
     */
    public static function unreadable(): self
    {
        return new self('integration.unreadable', __('integrations.account_refused.unreadable'));
    }

    /**
     * Refuses a question to GitHub that can reach past the repositories a chat opens.
     */
    public static function unplaced(string $field): self
    {
        return new self('integration.unplaced', __('integrations.account_refused.unplaced', ['field' => $field]));
    }

    /**
     * Refuses an account whose login GitHub no longer takes.
     */
    public static function signInAgain(string $account): self
    {
        return new self('integration.sign_in_again', __('integrations.account_refused.sign_in_again', [
            'name' => $account,
        ]));
    }

    /**
     * Refuses Git a repository that another chat whose message reached the turn does not open.
     */
    public static function heldBack(string $repository): self
    {
        return new self('integration.held_back', __('integrations.account_refused.held_back', [
            'repository' => $repository,
        ]));
    }

    /**
     * No GitHub account an agent may use reaches the repository.
     */
    public static function noneReaches(string $repository): self
    {
        return new self('integration.none_reaches', __('integrations.account_refused.none_reaches', [
            'repository' => $repository,
        ]));
    }

    /**
     * Refuses an account whose saved token can no longer be read, which only connecting it again repairs.
     */
    public static function reconnect(SecretUnreadable $cause): self
    {
        return new self('integration.reconnect', __('integrations.account_refused.reconnect'), previous: $cause);
    }

    /**
     * Refuses for now when the journal's store of secrets cannot be reached.
     */
    public static function retry(SecretServiceUnreachable $cause): self
    {
        return new self('integration.retry', __('integrations.account_refused.retry'), previous: $cause);
    }

    /**
     * Refuses for now when the service requires the journal to wait before its next request.
     */
    public static function throttled(string $provider): self
    {
        return new self('integration.throttled', __('integrations.account_refused.throttled', [
            'provider' => $provider,
        ]));
    }

    /**
     * Refuses for now when the service cannot be reached or fails to answer.
     *
     * @param  string  $provider
     * @param  Option<TransportFailure>  $cause
     * @return self
     */
    public static function unreachable(string $provider, Option $cause = new None()): self
    {
        $message = __('integrations.account_refused.not_answering', ['provider' => $provider]);

        return new self('integration.not_answering', $message, previous: $cause);
    }

    /**
     * Refuses to set an account in a chat its user may not write in.
     */
    public static function notInChat(): self
    {
        return new self('integration.not_in_chat', __('integrations.account_refused.not_in_chat'));
    }

    /**
     * Refuses a text that is no address of a repository.
     */
    public static function noAddress(): self
    {
        return new self('integration.no_address', __('integrations.account_refused.no_address'), 'repository');
    }

    /**
     * Refuses an answer the journal cannot use: a redirect, one too large or one of the wrong shape.
     */
    public static function unusableResponse(string $provider): self
    {
        return new self('integration.wrong_answer', __('integrations.account_refused.wrong_answer', [
            'provider' => $provider,
        ]));
    }

    /**
     * Refuses a service whose host does not lead only to the public internet.
     */
    public static function notPublic(string $provider, PublicAddressRefused $cause): self
    {
        $message = __('integrations.account_refused.not_public', ['provider' => $provider]);

        return new self('integration.not_public', $message, previous: $cause);
    }
}
