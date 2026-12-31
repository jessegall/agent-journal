<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * An action as it was found in what a service says about itself: one the journal can do, with the ways it may sign in, or
 * one it cannot do and why.
 */
final class ReadActionData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $detail  its method and path, or the name of the tool
     * @param  Option<IntegrationActionData>  $action
     * @param  list<string>  $signIns  the keys of the ways it may sign in
     * @param  bool  $isPublic  whether it needs no sign-in
     * @param  Option<string>  $reason  why the journal cannot do it
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $detail,
        #[WithCastAndTransformer(OptionCast::class, IntegrationActionData::class)]
        public readonly Option $action,
        public readonly array $signIns,
        public readonly bool $isPublic,
        public readonly Option $reason,
    ) {}

    /**
     * An action an integration offers already, as it would be read again.
     */
    public static function fromIntegrationAction(IntegrationActionData $action): self
    {
        $signIns = array_map(
            static fn (SignInChoiceData $choice): string => $choice->key,
            SignInChoiceData::choicesOf($action->signIn),
        );

        return self::from([
            'key' => $action->key,
            'label' => $action->label,
            'detail' => $action->request(),
            'action' => $action,
            'signIns' => $signIns,
            'isPublic' => $signIns === [],
        ]);
    }

    /**
     * The action as it signs in the chosen way; none when the journal cannot do it, or not with that way.
     *
     * @param  Option<SignInChoiceData>  $choice
     * @return Option<IntegrationActionData>
     */
    public function offeredWith(Option $choice): Option
    {
        $signedIn = $choice->filter($this->signsInWith(...))->flatMap($this->signingInWith(...));

        if ($this->isPublic) {
            return $signedIn->orElse($this->action);
        }

        return $signedIn;
    }

    /**
     * The action as one that also accepts the way to sign in.
     */
    public function acceptingSignIn(SignInChoiceData $choice): self
    {
        return self::from([
            ...$this->all(),
            'signIns' => [...$this->signIns, $choice->key],
        ]);
    }

    /**
     * The action as one that signs in with the ways, when it signs in at all.
     *
     * @param  list<string>  $keys
     * @return self
     */
    public function signingInWithKeys(array $keys): self
    {
        if ($this->signIns === []) {
            return $this;
        }

        return self::from([
            ...$this->all(),
            'signIns' => $keys,
        ]);
    }

    /**
     * The action as one of a service that signs in one way only, which the specification names with the replaced keys; one the journal
     * cannot do when it needs another way.
     *
     * @param  string  $key
     * @param  list<string>  $replacedKeys
     * @return self
     */
    public function signingInOnlyWith(string $key, array $replacedKeys): self
    {
        if (array_intersect($this->signIns, $replacedKeys) !== []) {
            return $this->signingInWithKeys([$key]);
        }

        if ($this->isPublic || $this->signIns === []) {
            return $this->signingInWithKeys([]);
        }

        return self::from([
            ...$this->except('action')->all(),
            'signIns' => [],
            'reason' => __('integrations.unavailable_action.other_sign_in'),
        ]);
    }

    /**
     * The action itself, or as one the journal cannot do when it takes a value that signs in as an argument: whoever calls
     * it would then have to hold the key.
     *
     * @param  list<SignInChoiceData>  $signIns  every way to sign in to its service
     * @return self
     */
    public function withoutSignInArguments(array $signIns): self
    {
        $names = ['authorization'];

        foreach (array_merge(...array_column($signIns, 'credentials')) as $credential) {
            $names = [...$names, ...$credential->field->map(strtolower(...))];
        }

        $takesSignIn = $this->action
            ->filter(static fn (IntegrationActionData $action): bool => $action->takesBesideBody($names))
            ->isDefined();

        if (! $takesSignIn) {
            return $this;
        }

        return self::from([
            ...$this->except('action')->all(),
            'reason' => __('integrations.unavailable_action.key_argument'),
        ]);
    }

    /**
     * Whether agents do the action at once, as it only reads; any other asks the owner of the integration first.
     */
    public function runsAtOnce(): bool
    {
        return $this->action->filter(static fn (IntegrationActionData $action): bool => $action->isRead)->isDefined();
    }

    /**
     * The action as the agent that proposed it reads it.
     *
     * @return ProposalActionData
     */
    public function facts(): ProposalActionData
    {
        $runs = $this->runsAtOnce() ? 'at_once' : 'asks_owner';

        return ProposalActionData::from([
            'key' => $this->key,
            'request' => $this->detail,
            'runs' => __("integrations.proposal.{$runs}"),
            'signsIn' => $this->signIns !== [],
        ]);
    }

    /**
     * Whether the way to sign in is one the action accepts.
     */
    private function signsInWith(SignInChoiceData $choice): bool
    {
        return in_array($choice->key, $this->signIns, true);
    }

    /**
     * The action as it signs in the way.
     *
     * @param  SignInChoiceData  $choice
     * @return Option<IntegrationActionData>
     */
    private function signingInWith(SignInChoiceData $choice): Option
    {
        return $this->action->map(static fn (IntegrationActionData $action): IntegrationActionData => (
            $action->signingInWith($choice->credentials)
        ));
    }

    /**
     * Why the action is not offered with the chosen way to sign in; none when it is.
     *
     * @param  Option<SignInChoiceData>  $choice
     * @return Option<string>
     */
    public function reasonWith(Option $choice): Option
    {
        if ($this->reason->isDefined() || $this->offeredWith($choice)->isDefined()) {
            return $this->reason;
        }

        return new Some(__('integrations.unavailable_action.other_sign_in'));
    }
}
