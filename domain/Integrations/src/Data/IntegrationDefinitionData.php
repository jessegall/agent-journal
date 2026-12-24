<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\IntegrationSource;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * An imported service as its owner reviewed it: the one address its requests go to, what they sign in with, and the
 * actions it offers.
 */
final class IntegrationDefinitionData extends JournalData
{
    /**
     * @param  IntegrationSource  $source
     * @param  string  $destination  the https address every request of it starts with
     * @param  list<IntegrationActionData>  $actions
     * @param  list<SignInCredentialData>  $signIn  what its saved sign-in holds; empty for a public service
     */
    public function __construct(
        public readonly IntegrationSource $source,
        public readonly string $destination,
        #[DataCollectionOf(IntegrationActionData::class)]
        public readonly array $actions,
        #[DataCollectionOf(SignInCredentialData::class)]
        public readonly array $signIn = [],
    ) {}

    /**
     * The host of the service, as a user reads its address.
     */
    public function host(): string
    {
        return (string) parse_url($this->destination, PHP_URL_HOST);
    }

    /**
     * What the service is signed in to with, as a user reads it.
     */
    public function signInLabel(): string
    {
        $names = array_map(
            static fn (SignInCredentialData $credential): string => (
                __("integrations.sign_in_names.{$credential->type->value}")
            ),
            $this->signIn,
        );

        return Option::fromValue($names)
            ->map(static fn (array $given): string => implode(' · ', $given))
            ->getOrElse(__('integrations.sign_in_names.none'));
    }

    /**
     * Whether a sign-in of the other definition is one for this one: the same credentials, sent to the same address.
     */
    public function signsInAs(self $other): bool
    {
        $credentials = $this->toArray()['signIn'];

        return $this->destination === $other->destination && $credentials === $other->toArray()['signIn'];
    }

    /**
     * Whether it can go on with the sign-in of the other definition, or needs none.
     */
    public function takesSignInOf(self $other): bool
    {
        return $this->signIn === [] || $this->signsInAs($other);
    }

    /**
     * Whether an action that does more than read is new or changed in the version.
     */
    public function changesWritesIn(int $version): bool
    {
        return array_any(
            $this->actions,
            static fn (IntegrationActionData $action): bool => ! $action->isRead && $action->version === $version,
        );
    }

    /**
     * Whether an action that does more than read is new or changed since the version.
     */
    public function changesWritesAfter(int $version): bool
    {
        return array_any(
            $this->actions,
            static fn (IntegrationActionData $action): bool => ! $action->isRead && $action->version > $version,
        );
    }

    /**
     * Whether it has an action that does more than read.
     */
    public function hasWrites(): bool
    {
        return $this->changesWritesAfter(0);
    }

    /**
     * The action with the key in exactly the version; none when it changed since or is no longer offered.
     *
     * @param  string  $key
     * @param  int  $version
     * @return Option<IntegrationActionData>
     */
    public function find(string $key, int $version): Option
    {
        $actions = array_column($this->actions, null, 'key');

        return Option::fromArraysValue($actions, $key)->filter(
            static fn (IntegrationActionData $action): bool => $action->version === $version,
        );
    }

    /**
     * The definition as it replaces the one before: an action that did not change keeps its version, every other one gets
     * the new version. A new address changes them all.
     */
    public function replacing(self $previous, int $version): self
    {
        $kept = $previous->actionsAt($this->destination);
        $actions = [];

        foreach ($this->actions as $action) {
            $actions[] = $action->atVersion(self::versionOf($action, $kept, $version));
        }

        return self::from([
            ...$this->all(),
            'actions' => $actions,
        ]);
    }

    /**
     * The actions by their keys, when the service is at the address; empty for any other address.
     *
     * @param  string  $destination
     * @return array<string, IntegrationActionData>
     */
    private function actionsAt(string $destination): array
    {
        if ($this->destination !== $destination) {
            return [];
        }

        return array_column($this->actions, null, 'key');
    }

    /**
     * The version the action had before when it did not change; the new one otherwise.
     *
     * @param  IntegrationActionData  $action
     * @param  array<string, IntegrationActionData>  $kept
     * @param  int  $version
     * @return int
     */
    private static function versionOf(IntegrationActionData $action, array $kept, int $version): int
    {
        return Option::fromArraysValue($kept, $action->key)
            ->filter($action->isSameAs(...))
            ->map(static fn (IntegrationActionData $before): int => $before->version)
            ->getOrElse($version);
    }
}
