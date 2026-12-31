<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Throwable;

/**
 * Thrown when an agent cannot do an action of a service. Its message says what the agent can do about it, and never what
 * the service answered.
 */
final class ActionRefused extends DomainRefusal
{
    /**
     * The refusal of a sign-in the service no longer takes.
     */
    private const string SIGNED_OUT = 'action.signed_out';

    /**
     * What each refusal says about a change that was on its way; every other one means that nothing was done.
     */
    private const array OUTCOMES = [
        'action.unreachable' => IntegrationChangeStatus::Unknown,
        'action.unsafe_output' => IntegrationChangeStatus::Sent,
    ];

    /**
     * What each refusal says about a request that reached the service; every other one means that none left.
     */
    private const array CALLS = [
        'action.unreachable' => CallOutcome::NoAnswer,
        'action.unsafe_output' => CallOutcome::Done,
        'action.throttled' => CallOutcome::Refused,
        'action.sign_in_missing' => CallOutcome::Refused,
        self::SIGNED_OUT => CallOutcome::Refused,
    ];

    /**
     * What came of the call of the service that ended with this refusal; none when nothing was sent.
     *
     * @return Option<CallOutcome>
     */
    public function callOutcome(): Option
    {
        return Option::fromArraysValue(self::CALLS, $this->refusal);
    }

    /**
     * What came of a change that ended with this refusal.
     */
    public function outcome(): IntegrationChangeStatus
    {
        return self::OUTCOMES[$this->refusal] ?? IntegrationChangeStatus::NotSent;
    }

    /**
     * An action that is not offered to the agent: unknown, changed since, switched off or of a service that is gone.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function unavailable(Option|Throwable $cause = new None()): self
    {
        return new self(
            'action.unavailable',
            __('integrations.action_refused.unavailable'),
            previous: $cause,
            nextStep: self::unavailablePrompt(),
        );
    }

    /**
     * An action of a service that is not on the list of the agent.
     */
    public static function notOnList(string $service, string $user): self
    {
        return new self('action.not_on_list', __('integrations.action_refused.not_on_list', [
            'service' => $service,
            'user' => $user,
        ]));
    }

    /**
     * An argument that is missing, unknown or does not fit.
     *
     * @param  list<array-key>  $path  the names that lead to it
     * @return self
     */
    public static function argument(array $path): self
    {
        return new self(
            'action.argument',
            __('integrations.action_refused.argument', ['name' => implode('.', $path)]),
            nextStep: __('integrations.prompts.action_refused.argument'),
        );
    }

    /**
     * A service that does not answer, or not in time.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function unreachable(Option|Throwable $cause = new None()): self
    {
        return new self('action.unreachable', __('integrations.action_refused.unreachable'), previous: $cause);
    }

    /**
     * A call that was not sent, as so many others wait for an answer already.
     */
    public static function busy(): self
    {
        return new self('action.busy', __('integrations.action_refused.busy'));
    }

    /**
     * The sign-in is being renewed for another call.
     */
    public static function renewing(): self
    {
        return new self('action.busy', __('integrations.action_refused.renewing'));
    }

    /**
     * A service that wants the journal to wait.
     */
    public static function throttled(): self
    {
        return new self('action.throttled', __('integrations.action_refused.throttled'));
    }

    /**
     * A service that no longer accepts the saved sign-in.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function signedOut(Option|Throwable $cause = new None()): self
    {
        return new self(self::SIGNED_OUT, __('integrations.action_refused.signed_out'), previous: $cause);
    }

    /**
     * A service that wants a sign-in, while none is saved.
     */
    public static function signInMissing(Throwable $cause): self
    {
        return new self('action.sign_in_missing', __('integrations.action_refused.sign_in_missing'), previous: $cause);
    }

    /**
     * Whether the service turned the saved sign-in down.
     */
    public function isSignedOut(): bool
    {
        return $this->refusal === self::SIGNED_OUT;
    }

    /**
     * An answer the journal holds back: too large, not a text, or with something in it that looks like a key.
     */
    public static function unsafeOutput(): self
    {
        return new self('action.unsafe_output', __('integrations.action_refused.unsafe_output'));
    }

    /**
     * An address that does not lead to the public internet.
     *
     * @param  Option<Throwable>|Throwable  $cause
     * @return self
     */
    public static function notPublic(Option|Throwable $cause = new None()): self
    {
        return new self('action.not_public', __('integrations.action_refused.not_public'), previous: $cause);
    }

    /**
     * What the agent does next when an action is not offered.
     */
    private static function unavailablePrompt(): string
    {
        return __('integrations.prompts.action_refused.unavailable');
    }
}
