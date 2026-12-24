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
