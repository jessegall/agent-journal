<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Models;

use App\Deprecated\Bus\CommandName;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\Prunable;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Data\RecoveryCall;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use App\Deprecated\Shell\Events\CommandReceiptCompleted;
use App\Deprecated\Shell\Events\CommandReceiptExpired;
use App\Deprecated\Shell\Events\CommandReceiptRefused;
use App\Deprecated\Shell\Exceptions\RefusalReplayed;
use App\Deprecated\Shell\Exceptions\RequestKeyExpired;
use App\Deprecated\Shell\ReceiptCaller;
use App\Deprecated\Shell\ReceiptCallerFinder;
use App\Deprecated\Shell\Receipts\Data\ReceiptResultData;
use App\Deprecated\Shell\Receipts\ReceiptTarget;
use App\Deprecated\Shell\Resources\ShellReceiptResource;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\PlainValue;
use App\Deprecated\Support\ReceiptRetention;
use App\Deprecated\Support\RecordedWrite;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\MassPrunable;

/**
 * @property string $id
 * @property string $author_type
 * @property string $author_id
 * @property string|null $session_id
 * @property int $contract_major
 * @property string $request_key
 * @property string $command
 * @property string $fingerprint
 * @property ReceiptStatus $status
 * @property ReceiptResultData|null $result
 * @property string|null $refusal_code
 * @property string|null $refusal_message
 * @property RecoveryCall|null $refusal_recovery
 * @property CarbonImmutable $answers_until
 * @property CarbonImmutable|null $refuses_until
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $target
 * @property-read RecordMetadata $record_metadata
 * @property-read RecordedWrite $to_operation
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ShellReceipt extends JournalModel implements Prunable, RootModel
{
    use Linkable;
    use MassPrunable;

    /**
     * The major version of the agent contract the keys belong to; a new major starts a new key space.
     */
    public const int CONTRACT_MAJOR = 1;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReceiptStatus::class,
            'result' => ReceiptResultData::class,
            'refusal_recovery' => RecoveryCall::class,
            'contract_major' => 'integer',
            'answers_until' => 'immutable_datetime',
            'refuses_until' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::addGlobalScope(
            'caller',
            static fn (Builder $query) => Container::getInstance()->make(
                ReceiptCallerFinder::class,
            )->current()->limitReadable($query),
        );
    }

    // ----------[ Constructors ]----------

    /**
     * Takes the key for a command that is about to run.
     */
    public static function create(
        ReceiptCaller $caller,
        string $requestKey,
        object $command,
        ReceiptRetention $retention,
    ): self {
        $now = CarbonImmutable::now();

        $receipt = new self();
        $receipt->setRequestReceipt($caller, $requestKey, $command, $retention, $now);
        $receipt->saveAndAssert();

        return $receipt;
    }

    // ----------[ Mutations ]----------

    /**
     * The receipt is past its retention: it keeps its key, refused for good, and forgets its result.
     */
    public function expire(): void
    {
        $this->status = ReceiptStatus::Expired;
        $this->result = null;
        $this->refusal_code = null;
        $this->refusal_message = null;
        $this->saveAndAssert();
        $this->raise(new CommandReceiptExpired($this->id, $this->command));
    }

    /**
     * The command finished, and the receipt keeps its reply.
     */
    public function complete(mixed $reply): void
    {
        $this->status = ReceiptStatus::Completed;
        $this->result = ReceiptResultData::of($reply);
        $this->saveAndAssert();
        $this->raise(new CommandReceiptCompleted($this->id, $this->command));
    }

    /**
     * The key this write took in a transaction it joined is marked refused, unless it already holds a completed
     * result: a refusal now, such as revoked rights on a replay, never replaces that.
     */
    public function refuse(RefusalCode $code, string $message, RecoveryCall|null $recovery = null): void
    {
        if ($this->status === ReceiptStatus::Completed) {
            return;
        }

        $this->status = ReceiptStatus::Refused;
        $this->refusal_code = $code->value;
        $this->refusal_message = $message;
        $this->refusal_recovery = $recovery;
        $this->saveAndAssert();
        $this->raise(new CommandReceiptRefused($this->id, $code, $this->command));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this receipt's key may answer the command: the key expired and is used again, or it holds this command.
     */
    public function admitsCommand(object $command): bool
    {
        return $this->isExpired() || $this->isFor($command);
    }

    public function isFor(object $command): bool
    {
        return hash_equals($this->fingerprint, PlainValue::digestOf($command));
    }

    /**
     * Whether the receipt no longer answers a repeat: expired, or past its retention before the prune expired it.
     */
    public function isForTarget(string $target): bool
    {
        return $this->target !== null && hash_equals($this->target, $target);
    }

    public function isExpired(): bool
    {
        return $this->status === ReceiptStatus::Expired || $this->answers_until->isPast();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShellReceiptResource
    {
        return ShellReceiptResource::from($this);
    }

    /**
     * The answer the write got the first time: its result again, or its refusal thrown again.
     *
     * @throws RefusalReplayed
     * @throws RequestKeyExpired
     */
    public function replay(): mixed
    {
        $this->assertReplayable();

        return $this->result->reply();
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RecordedWrite, never>
     */
    protected function toOperation(): Attribute
    {
        return Accessor::get(fn () => $this->recordedWrite());
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a replay of an expired key, and replays a refusal as the refusal it recorded.
     *
     * @throws RequestKeyExpired
     * @throws RefusalReplayed
     */
    private function assertReplayable(): void
    {
        if ($this->isExpired()) {
            throw RequestKeyExpired::for($this->request_key);
        }

        if ($this->status === ReceiptStatus::Refused) {
            $code = RefusalCode::from((string) $this->refusal_code);

            throw RefusalReplayed::of(
                $code,
                (string) $this->refusal_message,
                $this->refusal_recovery,
            );
        }
    }

    // ----------[ Internals ]----------

    private function recordedWrite(): RecordedWrite
    {
        $name = CommandName::of($this->command);
        $refusal = $this->refusal();
        $createdAt = CarbonImmutable::instance($this->created_at ?? CarbonImmutable::now());

        return new RecordedWrite(
            $this->request_key,
            $name,
            $this->status,
            $this->result?->value,
            $refusal,
            $this->refusal_message,
            $createdAt,
        );
    }

    private function setRequestReceipt(
        ReceiptCaller $caller,
        string $requestKey,
        object $command,
        ReceiptRetention $retention,
        CarbonImmutable $now,
    ): void {
        $this->author_type = $caller->actor->type;
        $this->author_id = $caller->actor->id;
        $this->session_id = $caller->sessionId;
        $this->contract_major = self::CONTRACT_MAJOR;
        $this->request_key = $requestKey;
        $this->command = $command::class;
        $this->fingerprint = PlainValue::digestOf($command);
        $this->target = new ReceiptTarget($command)->key();
        $this->answers_until = $retention->repliesUntil($now);
        $this->refuses_until = $retention->refusesUntil($now);
        $this->status = ReceiptStatus::Taken;
    }

    // ----------[ Scopes ]----------

    /**
     * The receipts in the order they were made, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * Receipts of every caller whose answer is kept no longer and that are not yet expired, for the prune.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pastRetention(Builder $query, CarbonImmutable $now): void
    {
        $query->withoutGlobalScope('caller')->where('answers_until', '<', $now)->whereNot(
            'status',
            ReceiptStatus::Expired->value,
        );
    }

    /**
     * The oldest receipts past their retention now, at most this many, for one pass of the expiry.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function dueForExpiry(Builder $query, int $limit): void
    {
        $query->pastRetention(CarbonImmutable::now())->oldestFirst()->limit($limit);
    }

    /**
     * Receipts of every caller whose key is refused no longer, for the prune.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pastRefusalWindow(Builder $query, CarbonImmutable $now): void
    {
        // An empty refuses_until keeps the key refused for good, so its refused receipt is never pruned.
        $query->withoutGlobalScope('caller')->whereNotNull('refuses_until')->where('refuses_until', '<', $now);
    }

    /**
     * The receipt of the command's request under this contract.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofRequest(Builder $query, string $command, string $requestKey): void
    {
        $query->where('command', $command)
            ->where('contract_major', self::CONTRACT_MAJOR)
            ->where('request_key', $requestKey);
    }

    /**
     * The receipts the caller wrote in its own session, read past the scope that keeps a caller to what it may read back.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofCaller(Builder $query, ReceiptCaller $caller): void
    {
        $query->withoutGlobalScope('caller');
        $caller->limit($query);
    }

    /**
     * The receipts of the command its author ran.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofCommandBy(Builder $query, string $command, string $authorId): void
    {
        $query->where('command', $command)->where('author_id', $authorId);
    }

    /**
     * The receipts made at or after the time.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function createdSince(Builder $query, CarbonImmutable $since): void
    {
        $query->where('created_at', '>=', $since);
    }

    /**
     * The rows of the given request key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withRequestKey(Builder $query, string $requestKey): void
    {
        $query->where('request_key', $requestKey);
    }

    /**
     * The rows of the given contract major.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withContractMajor(Builder $query, int $major): void
    {
        $query->where('contract_major', $major);
    }

    /**
     * The rows by created at descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function newestCreatedFirst(Builder $query): void
    {
        $query->orderByDesc('created_at');
    }

    private function refusal(): RefusalCode|null
    {
        if ($this->refusal_code === null) {
            return null;
        }

        return RefusalCode::from($this->refusal_code);
    }

    /**
     * The refused receipts past their refusal window; a key refused for good keeps its receipt.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->pastRefusalWindow(CarbonImmutable::now());
    }
}
