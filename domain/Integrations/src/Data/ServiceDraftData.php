<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Support\Str;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * A service between the steps of the dialog that adds or replaces it: what was read, and how it signs in.
 */
final class ServiceDraftData extends JournalData
{
    /**
     * @param  string  $id
     * @param  ServiceReadingData  $reading
     * @param  string  $accountId  the account it replaces, or the id its new account gets
     * @param  bool  $isReplacement
     * @param  int  $version  the version of the account it replaces
     * @param  Option<string>  $signInKey  the way to sign in that was chosen
     * @param  Option<SavedSignInData>  $signIn  none for a public service, and to keep the sign-in the account has
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ServiceReadingData $reading,
        #[Ulid]
        public readonly string $accountId,
        public readonly bool $isReplacement,
        public readonly int $version = 1,
        public readonly Option $signInKey = new None(),
        #[SensitiveParameter]
        #[WithCastAndTransformer(OptionCast::class, SavedSignInData::class)]
        public readonly Option $signIn = new None(),
    ) {}

    /**
     * The draft of a new service, or of the one that replaces what the account offers.
     *
     * @param  ServiceReadingData  $reading
     * @param  Option<IntegrationAccount>  $replaced
     * @return self
     */
    public static function ofReading(ServiceReadingData $reading, Option $replaced = new None()): self
    {
        $id = Str::lower((string) Str::ulid());

        $account = $replaced->map(static fn (IntegrationAccount $account): array => [
            'accountId' => $account->id,
            'isReplacement' => true,
            'version' => $account->version,
        ]);

        return self::from([
            'id' => $id,
            'reading' => $reading,
            ...$account->getOrElse(['accountId' => $id]),
        ]);
    }

    /**
     * The draft with a newer reading of the service, such as its tools once it is signed in.
     */
    public function withReading(ServiceReadingData $reading): self
    {
        return self::from([
            ...$this->all(),
            'reading' => $reading,
        ]);
    }

    /**
     * The draft that signs in the way with the key, with a new sign-in.
     */
    public function withSignIn(string $key, #[SensitiveParameter] SavedSignInData $signIn): self
    {
        return self::from([
            ...$this->all(),
            'signInKey' => $key,
            'signIn' => $signIn,
        ]);
    }

    /**
     * The draft that keeps the sign-in of the account it replaces; without one when that account has none.
     *
     * @param  IntegrationDefinitionData  $replaced
     * @return self
     *
     * @throws ServiceDraftRefused when the service moved to another address, which may not get that sign-in
     */
    public function keepingSignInOf(IntegrationDefinitionData $replaced): self
    {
        if ($replaced->signIn === []) {
            return $this->withoutSignIn();
        }

        if ($replaced->destination !== $this->destination()) {
            throw ServiceDraftRefused::signInMissing();
        }

        return self::from([
            ...$this->withoutSignIn()->all(),
            'signInKey' => SignInChoiceData::of($replaced->signIn)->key,
        ]);
    }

    /**
     * The draft of a service that is used without a sign-in.
     */
    public function withoutSignIn(): self
    {
        return self::from($this->except('signInKey', 'signIn')->all());
    }

    /**
     * The address the service answers at.
     */
    public function destination(): string
    {
        return $this->reading->destination;
    }

    /**
     * Whether its service is a remote MCP server.
     */
    public function isRemoteServer(): bool
    {
        return $this->reading->source->is(IntegrationSource::Mcp);
    }

    /**
     * Whether an action can be used without a sign-in.
     */
    public function hasPublicActions(): bool
    {
        return array_any($this->reading->actions, static fn (ReadActionData $action): bool => $action->isPublic);
    }

    /**
     * The way to sign in that was chosen.
     *
     * @return Option<SignInChoiceData>
     */
    public function choice(): Option
    {
        return $this->signInKey->flatMap($this->reading->signIn(...));
    }

    /**
     * Whether its service is a remote MCP server whose tools were not read yet, as it wants a sign-in first.
     */
    public function waitsForTools(): bool
    {
        return $this->isRemoteServer() && $this->reading->actions === [];
    }

    /**
     * What is saved of the draft: its service under the name, with the chosen actions it can do.
     *
     * @param  string  $name
     * @param  ActionChoiceData  $chosen
     * @return DescribedServiceData
     *
     * @throws ServiceDraftRefused when no action is left
     */
    public function toService(string $name, ActionChoiceData $chosen): DescribedServiceData
    {
        $choice = $this->choice();

        $definition = IntegrationDefinitionData::from([
            'source' => $this->reading->source,
            'destination' => $this->reading->destination,
            'signIn' => $choice->map(static fn (SignInChoiceData $way): array => $way->credentials)->getOrElse([]),
            'actions' => $this->offeredActions($choice, $chosen),
        ]);

        return DescribedServiceData::validateAndCreate([
            'accountId' => $this->accountId,
            'name' => $name,
            'definition' => $definition,
            'signIn' => $this->signIn,
            'version' => $this->version,
        ]);
    }

    /**
     * The chosen actions that can be done with the way to sign in.
     *
     * @param  Option<SignInChoiceData>  $choice
     * @param  ActionChoiceData  $chosen
     * @return list<IntegrationActionData>
     *
     * @throws ServiceDraftRefused when none is left
     */
    private function offeredActions(Option $choice, ActionChoiceData $chosen): array
    {
        $actions = [];

        foreach ($this->reading->actions as $read) {
            if (! $chosen->includes($read->key)) {
                continue;
            }

            foreach ($read->offeredWith($choice) as $action) {
                $actions[] = $action;
            }
        }

        if ($actions === []) {
            throw ServiceDraftRefused::withoutActions();
        }

        return $actions;
    }
}
