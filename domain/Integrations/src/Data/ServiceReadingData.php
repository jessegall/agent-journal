<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\IntegrationSource;
use Illuminate\Support\Arr;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What was read about a service before anyone reviewed it: its name and address, the ways to sign in and every action,
 * those the journal cannot do included.
 */
final class ServiceReadingData extends JournalData
{
    /**
     * @param  IntegrationSource  $source
     * @param  string  $name
     * @param  string  $destination
     * @param  list<SignInChoiceData>  $signIns
     * @param  list<ReadActionData>  $actions
     * @param  bool  $needsGivenClient  whether its sign-in page wants a client the user made there
     */
    public function __construct(
        public readonly IntegrationSource $source,
        public readonly string $name,
        public readonly string $destination,
        #[DataCollectionOf(SignInChoiceData::class)]
        public readonly array $signIns,
        #[DataCollectionOf(ReadActionData::class)]
        public readonly array $actions,
        public readonly bool $needsGivenClient,
    ) {}

    /**
     * What an integration offers now, as it would be read again.
     */
    public static function ofDefinition(string $name, IntegrationDefinitionData $definition): self
    {
        return self::from([
            'source' => $definition->source,
            'name' => $name,
            'destination' => $definition->destination,
            'signIns' => SignInChoiceData::choicesOf($definition->signIn),
            'actions' => array_map(ReadActionData::fromIntegrationAction(...), $definition->actions),
            'needsGivenClient' => false,
        ]);
    }

    /**
     * The service of which only the address is known, until the user lets it be read.
     */
    public static function unread(IntegrationSource $source, string $address): self
    {
        return self::from([
            'source' => $source,
            'name' => (string) parse_url($address, PHP_URL_HOST),
            'destination' => $address,
            'signIns' => [],
            'actions' => [],
            'needsGivenClient' => false,
        ]);
    }

    /**
     * Whether nothing was read at its address yet: a service that was read has actions, or wants a sign-in first.
     */
    public function isUnread(): bool
    {
        return $this->actions === [] && $this->signIns === [];
    }

    /**
     * The same service at the address without its actions: what is left when a change names none.
     */
    public function withoutActionsAt(string $destination): self
    {
        return self::from([
            ...$this->all(),
            'destination' => $destination,
            'signIns' => [],
            'actions' => [],
        ]);
    }

    /**
     * The service as it signs in where the other one does, when it names the same way; as it is when it names only others.
     */
    public function signingInAs(self $other): self
    {
        foreach ($other->signIns as $choice) {
            $same = array_column(array_filter($this->signIns, $choice->isSameWayAs(...)), 'key');

            if ($same === []) {
                continue;
            }

            $actions = array_map(
                static fn (ReadActionData $action): ReadActionData => $action->signingInOnlyWith($choice->key, $same),
                $this->actions,
            );

            return self::from([
                ...$this->all(),
                'signIns' => [$choice],
                'actions' => $actions,
            ]);
        }

        return $this;
    }

    /**
     * The service with the change over it: at its address, with each action that is new or different in it, and without
     * the removed ones. Every other action stays, and so does the way to sign in unless the change names another.
     *
     * @param  self  $change
     * @param  list<string>  $removedKeys
     * @return self
     */
    public function changedBy(self $change, array $removedKeys): self
    {
        $signIns = $change->signIns;

        if ($signIns === []) {
            $signIns = $this->signIns;
        }

        $signInKeys = array_column($signIns, 'key');
        $changed = array_column($change->actions, null, 'key');
        $actions = [];

        foreach ($this->actions as $action) {
            if (in_array($action->key, $removedKeys, true)) {
                continue;
            }

            $actions[] = $changed[$action->key] ?? $action->signingInWithKeys($signInKeys);

            unset($changed[$action->key]);
        }

        return self::from([
            ...$this->all(),
            'destination' => $change->destination,
            'signIns' => $signIns,
        ])->withActions([...$actions, ...array_values($changed)]);
    }

    /**
     * The service with only the actions the journal can do; none of them takes the sign-in as an argument.
     */
    public function withDoableActions(): self
    {
        $checked = array_map(
            fn (ReadActionData $action): ReadActionData => $action->withoutSignInArguments($this->signIns),
            $this->actions,
        );

        return $this->withActions(array_values(array_filter(
            $checked,
            static fn (ReadActionData $action): bool => $action->reason->isEmpty(),
        )));
    }

    /**
     * Whether the service can go on with the sign-in the definition has: it needs none, or the same one at the same
     * address.
     */
    public function keepsSignInOf(IntegrationDefinitionData $definition): bool
    {
        if ($this->signIns === []) {
            return true;
        }

        if ($this->destination !== $definition->destination) {
            return false;
        }

        return array_any(SignInChoiceData::choicesOf($definition->signIn), $this->offersSignIn(...));
    }

    /**
     * Whether the service can still be signed in to the same way.
     */
    private function offersSignIn(SignInChoiceData $choice): bool
    {
        return $this->signIn($choice->key)->filter($choice->isSameWayAs(...))->isDefined();
    }

    /**
     * Every action the journal can do.
     *
     * @return list<IntegrationActionData>
     */
    public function offeredActions(): array
    {
        $actions = [];

        foreach ($this->actions as $read) {
            foreach ($read->action as $action) {
                $actions[] = $action;
            }
        }

        return $actions;
    }

    /**
     * The same service for who signs in the way, where every action that needed no sign-in can still do without.
     */
    public function signingInWith(SignInChoiceData $choice, bool $needsGivenClient): self
    {
        return self::from([
            ...$this->all(),
            'signIns' => [$choice],
            'actions' => array_map(
                static fn (ReadActionData $action): ReadActionData => $action->acceptingSignIn($choice),
                $this->actions,
            ),
            'needsGivenClient' => $needsGivenClient,
        ]);
    }

    /**
     * The same service under the name.
     */
    public function named(string $name): self
    {
        return self::from([
            ...$this->all(),
            'name' => $name,
        ]);
    }

    /**
     * The same service with only the actions, and the ways to sign in they use.
     *
     * @param  list<ReadActionData>  $actions
     * @return self
     */
    public function withActions(array $actions): self
    {
        $used = array_merge(...array_column($actions, 'signIns'));

        return self::from([
            ...$this->all(),
            'actions' => $actions,
            'signIns' => array_values(array_filter(
                $this->signIns,
                static fn (SignInChoiceData $choice): bool => in_array($choice->key, $used, true),
            )),
        ]);
    }

    /**
     * Every way to sign in, in words; that there is none for a public service.
     */
    public function signInWords(): string
    {
        $labels = array_map(static fn (SignInChoiceData $choice): string => $choice->label(), $this->signIns);

        return Option::fromValue($labels)
            ->map(static fn (array $given): string => __('integrations.proposal.sign_in', [
                'ways' => Arr::join($given, ', ', ' '.__('integrations.sign_in_types.or').' '),
            ]))
            ->getOrElse(__('integrations.sign_in_types.none'));
    }

    /**
     * The way to sign in with the key.
     *
     * @param  string  $key
     * @return Option<SignInChoiceData>
     */
    public function signIn(string $key): Option
    {
        return Option::fromArraysValue(array_column($this->signIns, null, 'key'), $key);
    }
}
