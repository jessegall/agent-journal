<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Drivers\Enums\DisposableAttemptStatus;
use App\Engine\Drivers\Enums\PromptFailure;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
use stdClass;

/**
 * Keeps every try for the answer of a disposable agent: before it starts, and what came of it, without the question or
 * the answer.
 */
final readonly class DisposableAttemptLog
{
    /**
     * The table of the tries.
     */
    private const string TABLE = 'disposable_attempts';

    /**
     * How long a try is kept, in days; nobody asks its question again after that.
     */
    private const int KEPT_DAYS = 60;

    /**
     * How many tries are counted at once.
     */
    private const int COUNTED_LIMIT = 100;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * Keeps that the account is tried for the question, and gives the id of the try; none when it was tried before.
     *
     * @param  string  $requestKey
     * @param  int  $position
     * @param  string  $accountId
     * @return Option<string>
     */
    public function start(string $requestKey, int $position, string $accountId): Option
    {
        $id = (string) Str::ulid();

        $added = $this->database->table(self::TABLE)->insertOrIgnore([
            'id' => $id,
            'request_key' => $requestKey,
            'position' => $position,
            'account_id' => $accountId,
            'status' => DisposableAttemptStatus::Started->value,
            'created_at' => CarbonImmutable::now(),
        ]);

        return Option::when($added === 1, $id);
    }

    /**
     * Keeps what came of the try, with the tokens it measured.
     */
    public function settle(string $id, PromptOutcome $outcome): void
    {
        $status = $outcome->values->isDefined() ? DisposableAttemptStatus::Answered : DisposableAttemptStatus::Unusable;

        $failure = $outcome->failure->map(static fn (PromptFailure $reason): string => $reason->value);

        $this->attempt($id)->update([
            'status' => $status->value,
            'failure' => $failure->getOrElse(null),
            'used_tokens' => $outcome->usedTokens->getOrElse(null),
            'ended_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Whether the question has an answer already, or a try that may have one: asking it again could pay for it twice.
     */
    public function mayBeAnswered(string $requestKey): bool
    {
        return $this->ofRequest($requestKey)
            ->where('status', '<>', DisposableAttemptStatus::Unusable->value)
            ->exists();
    }

    /**
     * The accounts that were tried for the question, by their ids.
     *
     * @param  string  $requestKey
     * @return list<string>
     */
    public function triedAccountIds(string $requestKey): array
    {
        return array_map(strval(...), $this->ofRequest($requestKey)->pluck('account_id')->values()->all());
    }

    /**
     * The tries whose tokens are not in the week of their account yet, the oldest first.
     *
     * @return list<DisposableAttempt>
     */
    public function uncounted(): array
    {
        return $this->database->table(self::TABLE)
            ->whereNotNull('used_tokens')
            ->whereNull('counted_at')
            ->oldest('id')
            ->limit(self::COUNTED_LIMIT)
            ->get()
            ->map(static fn (stdClass $row): DisposableAttempt => new DisposableAttempt(
                $row->id,
                $row->account_id,
                $row->used_tokens,
                CarbonImmutable::parse($row->ended_at),
            ))
            ->values()
            ->all();
    }

    /**
     * Keeps that the tokens of the try are in the week of its account.
     */
    public function markCounted(string $id): void
    {
        $this->attempt($id)->update(['counted_at' => CarbonImmutable::now()]);
    }

    /**
     * Lets go of the tries nobody asks for again. One whose tokens still have to be counted stays, however old it is.
     */
    public function deleteOld(): void
    {
        $this->database->table(self::TABLE)
            ->where('created_at', '<', CarbonImmutable::now()->subDays(self::KEPT_DAYS))
            ->where(static fn (Builder $tries) => $tries->whereNull('used_tokens')->orWhereNotNull('counted_at'))
            ->delete();
    }

    /**
     * The try with the id.
     */
    private function attempt(string $id): Builder
    {
        return $this->database->table(self::TABLE)->where('id', $id);
    }

    /**
     * The tries for the question.
     */
    private function ofRequest(string $requestKey): Builder
    {
        return $this->database->table(self::TABLE)->where('request_key', $requestKey);
    }
}
