<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Dtos\GithubIdentity;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\IntegrationAccountUpdated;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\Concerns\Api\IntegrationAccountRelationApi;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An actor's account with an outside service: it waits for its token behind a one-time code, then holds the service's
 * login and the reference of the sealed token. The root of the Integrations domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property IntegrationProvider $provider
 * @property IntegrationAccountStatus $status
 * @property Option<string> $code_digest
 * @property Carbon $code_expires_at
 * @property Option<string> $login
 * @property Option<string> $remote_id
 * @property Option<string> $secret_ref
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Option<string> $connect_command
 * @property-read Collection<int, RepositoryImport> $imports
 * @property-read int|null $imports_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofProvider(\Domain\Integrations\Enums\IntegrationProvider $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnDigest(string $digest)
 *
 * @mixin \Eloquent
 */
#[Table('integration_accounts')]
final class IntegrationAccount extends RootModel implements ListedRecord, ReadableRecord
{
    use IntegrationAccountRelationApi;
    use MatchesWords;

    protected const string WORDS_COLUMN = 'login';

    private const int CODE_MINUTES = 10;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'provider' => IntegrationProvider::class,
            'status' => IntegrationAccountStatus::class,
            'code_expires_at' => 'datetime',
            'code_digest' => OptionCast::class,
            'login' => OptionCast::class,
            'remote_id' => OptionCast::class,
            'secret_ref' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A waiting account with the next account number and a one-time code valid for ten minutes.
     */
    public static function create(Actor $actor, CreateIntegrationAccountData $data): self
    {
        self::assertNoneFor($actor, $data->provider);

        $account = new self();
        $account->id = $account->newUniqueId();
        $account->actor_id = $actor->getKey();
        $account->number = NumberAllocator::of(self::class)->next();
        $account->provider = $data->provider;
        $account->status = IntegrationAccountStatus::Waiting;
        $account->code_expires_at = now()->addMinutes(self::CODE_MINUTES)->startOfSecond();
        $account->code_digest = new Some(self::digestOf($account->codeValue()));
        $account->save();
        $account->raise(new IntegrationAccountCreated($account->id, $account->number, $account->actor_id));

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Connects the account with the identity of its token and the reference of the sealed token, and spends its code.
     */
    public function updateWith(
        UpdateIntegrationAccountData $data,
        GithubIdentity $identity,
        string $secretReference,
    ): void {
        $this->assertAcceptsCode($data->code);

        $this->status = IntegrationAccountStatus::Connected;
        $this->login = new Some($identity->login);
        $this->remote_id = new Some($identity->remoteId);
        $this->secret_ref = new Some($secretReference);
        $this->code_digest = None::create();
        $this->save();
        $this->raise(new IntegrationAccountUpdated($this->id, $this->number, $this->actor_id));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new IntegrationAccountDeleted($this->id, $this->number, $this->actor_id, $this->secret_ref));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): IntegrationAccountResource
    {
        return IntegrationAccountResource::from($this);
    }

    /**
     * The name that binds the account's sealed token to its actor and service.
     */
    public function secretOwner(): string
    {
        return "{$this->actor_id}|{$this->provider->value}";
    }

    /**
     * The reference of the sealed token; refused while the account is not connected.
     */
    public function secretReference(): string
    {
        return $this->secret_ref->getOrThrow(IntegrationAccountRefused::notConnected($this->number));
    }

    /**
     * The one-time code while the account waits for it; none once it was spent or ran out.
     *
     * @return Option<string>
     */
    public function oneTimeCode(): Option
    {
        if (! $this->isWaitingOnCode()) {
            return None::create();
        }

        return Some::create($this->codeValue());
    }

    /**
     * The account with its login, the line that connects it while it waits, and its imports.
     */
    public function toRecordReader(): RecordReaderData
    {
        $reader = RecordReaderData::titled($this->provider->label())
            ->withMeta("Integration {$this->number}")
            ->withState($this->status->label(), $this->status->tone())
            ->withFieldWhenSet('Connected as', $this->login)
            ->withFieldWhenSet('Run this line to connect', $this->connect_command);

        $reader = $this->status->withActionsOn($reader, $this->asResource());

        $lines = $this->importLines();

        if ($lines === []) {
            return $reader;
        }

        return $reader->withSection('Imports', $lines);
    }

    /**
     * The account as an item of the integrations list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('integrations.show', $this->id);
        $label = $this->provider->label();
        $item = ListPageItemData::of($this->id, $label, Icon::Github, $href);

        return $item->withLine($this->login->getOrElse('Waiting for its token'));
    }

    // ----------[ Accessors ]----------

    /**
     * The curl line that runs the connect script of the account's code.
     *
     * @return Attribute<Option<string>, never>
     */
    protected function connectCommand(): Attribute
    {
        return Attribute::get($this->connectLine(...));
    }

    // ----------[ Relations ]----------

    /**
     * The repository imports made with this account.
     *
     * @return HasMany<RepositoryImport, $this>
     */
    public function imports(): HasMany
    {
        return $this->hasMany(RepositoryImport::class, 'account_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a code that is wrong, already used or past its time, or an account that is not waiting.
     */
    public function assertAcceptsCode(string $code): void
    {
        if ($this->isNotAcceptingCode($code)) {
            throw IntegrationAccountRefused::codeRefused();
        }
    }

    /**
     * Refuses an account that is not connected yet.
     */
    public function assertConnected(): void
    {
        if ($this->status !== IntegrationAccountStatus::Connected) {
            throw IntegrationAccountRefused::notConnected($this->number);
        }
    }

    /**
     * Refuses a second account of the actor with the service.
     */
    private static function assertNoneFor(Actor $actor, IntegrationProvider $provider): void
    {
        if (self::query()->ofActor($actor->getKey())->ofProvider($provider)->exists()) {
            throw IntegrationAccountRefused::alreadyExists($provider->label());
        }
    }

    // ----------[ Internals ]----------

    /**
     * The account waiting on the one-time code, if one is.
     *
     * @return Option<self>
     */
    public static function findWaitingOnCode(string $code): Option
    {
        return self::query()->waitingOnDigest(self::digestOf($code))->option();
    }

    /**
     * The SHA-256 digest a code is kept as.
     */
    public static function digestOf(string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * The code that connects the account: made from its id and its time with the application key, so it is never
     * stored and the digest is all that is kept to check it by.
     */
    private function codeValue(): string
    {
        $source = "{$this->id}|{$this->code_expires_at->getTimestamp()}";

        return hash_hmac('sha256', $source, (string) config('app.key'));
    }

    /**
     * Whether the account still waits for its token and its code has not run out.
     */
    private function isWaitingOnCode(): bool
    {
        return $this->status === IntegrationAccountStatus::Waiting && $this->code_expires_at->isFuture();
    }

    /**
     * Whether the kept digest is the digest of the code.
     */
    private function hasDigestOf(string $code): bool
    {
        foreach ($this->code_digest as $digest) {
            return hash_equals($digest, self::digestOf($code));
        }

        return false;
    }

    /**
     * The line that fetches and runs the connect script, while the account waits for its code.
     *
     * @return Option<string>
     */
    private function connectLine(): Option
    {
        return $this->oneTimeCode()->map(self::connectCommandFor(...));
    }

    /**
     * The line that fetches and runs the script of the code.
     */
    private static function connectCommandFor(string $code): string
    {
        return 'curl -fsSL "'.route('integrations.script', $code).'" | sh';
    }

    /**
     * The account's imports as reader lines, newest first.
     *
     * @return list<ReaderLineData>
     */
    private function importLines(): array
    {
        return $this->imports()->newestNumberFirst()->get()->map(self::lineOf(...))->values()->all();
    }

    /**
     * One import as a reader line: its repository and its status.
     */
    private static function lineOf(RepositoryImport $import): ReaderLineData
    {
        return ReaderLineData::from(['text' => $import->repository, 'note' => $import->status->value]);
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the accounts by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Limits the query to the actor's accounts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the query to the accounts with the service.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProvider(Builder $query, IntegrationProvider $provider): void
    {
        $query->where('provider', $provider->value);
    }

    /**
     * Limits the query to the accounts that wait for the code with this digest, while it is still valid.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingOnDigest(Builder $query, string $digest): void
    {
        $query->where('status', IntegrationAccountStatus::Waiting->value)
            ->where('code_digest', $digest)
            ->where('code_expires_at', '>', now());
    }

    /**
     * Whether the account waits on no code or the code does not match.
     */
    private function isNotAcceptingCode(string $code): bool
    {
        return ! $this->isWaitingOnCode() || ! $this->hasDigestOf($code);
    }
}
