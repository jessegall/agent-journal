<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationProposal;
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
     * @param  Option<string>  $proposalId  the proposal of an agent it is the review of
     * @param  Option<int>  $restoredNumber  the version it brings back
     * @param  bool  $isSignInOnly  whether it signs the account in again and leaves everything else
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
        public readonly Option $proposalId = new None(),
        public readonly Option $restoredNumber = new None(),
        public readonly bool $isSignInOnly = false,
    ) {}

    /**
     * The draft of a new service, or of the one that replaces what the account offers.
     *
     * @param  ServiceReadingData  $reading
     * @param  Option<DescribedService>  $replaced
     * @return self
     */
    public static function ofReading(ServiceReadingData $reading, Option $replaced = new None()): self
    {
        $id = Str::lower((string) Str::ulid());

        $replacement = $replaced->map(static fn (DescribedService $service): array => [
            'accountId' => $service->account_id,
            'isReplacement' => true,
            'version' => $service->version,
        ]);

        return self::from([
            'id' => $id,
            'reading' => $reading,
            ...$replacement->getOrElse(['accountId' => $id]),
        ]);
    }

    /**
     * The draft that signs the service in again and changes nothing else.
     */
    public static function ofSignIn(DescribedService $service): self
    {
        $reading = ServiceReadingData::ofDefinition($service->account->displayName(), $service->definition);

        return self::from([
            ...self::ofReading($reading, new Some($service))->all(),
            'isSignInOnly' => true,
        ]);
    }

    /**
     * The draft that brings an earlier version back, for one that needs the key again.
     */
    public static function ofRestored(DescribedServiceData $service): self
    {
        return self::from([
            'id' => Str::lower((string) Str::ulid()),
            'reading' => ServiceReadingData::ofDefinition($service->name, $service->definition),
            'accountId' => $service->accountId,
            'isReplacement' => true,
            'version' => $service->version,
            'restoredNumber' => $service->restoredNumber,
        ]);
    }

    /**
     * The draft with which the user reviews what an agent proposed; a change goes on with the sign-in of its integration
     * when that still fits.
     */
    public static function ofProposal(IntegrationProposal $proposal): self
    {
        $id = Str::lower((string) Str::ulid());

        $change = $proposal->base_version->map(static fn (int $version): array => [
            'accountId' => $proposal->getService()->account_id,
            'isReplacement' => true,
            'version' => $version,
        ]);

        $draft = self::from([
            'id' => $id,
            'reading' => $proposal->reading->named($proposal->name),
            ...$change->getOrElse(['accountId' => $id]),
            'proposalId' => $proposal->id,
        ]);

        if (! $proposal->isChange() || $proposal->needsKey()) {
            return $draft;
        }

        return $proposal->replacedDefinition()->map($draft->keepingSignInOf(...))->getOrElse($draft);
    }

    /**
     * The draft with a newer reading of the service, such as its tools once it is signed in; what an agent proposed keeps
     * the name it was given.
     */
    public function withReading(ServiceReadingData $reading): self
    {
        $named = $this->proposalId->map(fn (): ServiceReadingData => $reading->named($this->reading->name));

        return self::from([
            ...$this->all(),
            'reading' => $named->getOrElse($reading),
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

        $kept = self::from([
            ...$this->withoutSignIn()->all(),
            'signInKey' => SignInChoiceData::of($replaced->signIn)->key,
        ]);

        if ($this->isChange() && $kept->choice()->isEmpty()) {
            throw ServiceDraftRefused::signInMissing();
        }

        return $kept;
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
     * Whether it is the review of a change an agent proposes to an integration there is.
     */
    public function isChange(): bool
    {
        return $this->isReplacement && $this->proposalId->isDefined();
    }

    /**
     * Whether the user has no sign-in to fill in: the service needs none, or it is there.
     */
    public function isReadyForReview(): bool
    {
        return $this->reading->signIns === [] || $this->signInKey->isDefined();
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
     * @param  Option<string>  $inboxId  the one chat it is used in; none for every chat of its owner
     * @return DescribedServiceData
     *
     * @throws ServiceDraftRefused when no action is left
     */
    public function toService(
        string $name,
        ActionChoiceData $chosen,
        Option $inboxId = new None(),
    ): DescribedServiceData {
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
            'inboxId' => $inboxId,
            'restoredNumber' => $this->restoredNumber,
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
