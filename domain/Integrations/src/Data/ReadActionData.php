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
