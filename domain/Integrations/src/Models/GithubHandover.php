<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\GithubHandoverStatus;
use Domain\Integrations\Events\GithubHandoverChanged;
use Domain\Integrations\Resources\GithubHandoverResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * An owner's request to connect GitHub with the GitHub CLI's login on a machine: it waits for the script of its one
 * line to hand the login over with its one-time code, of which only a digest is kept.
 *
 * @property string $id
 * @property string|null $code_digest
 * @property GithubHandoverStatus $status
 * @property CarbonImmutable $expires_at
 */
final class GithubHandover extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;

    /**
     * How long the line works.
     */
    public const int MINUTE_LIMIT = 10;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => GithubHandoverStatus::class,
            'expires_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The owner's new handover, waiting for the code of this digest.
     */
    public static function create(ActorReference $owner, string $codeDigest): self
    {
        $handover = new self();
        $handover->belongTo($owner);
        $handover->code_digest = $codeDigest;
        $handover->status = GithubHandoverStatus::Waiting;
        $handover->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTE_LIMIT);
        $handover->saveAndAssert();
        $handover->raise(new GithubHandoverChanged($handover->id, $handover->status));

        return $handover;
    }

    // ----------[ Mutations ]----------

    /**
     * The script handed the login over: the code is spent.
     */
    public function handOver(): void
    {
        $this->code_digest = null;
        $this->status = GithubHandoverStatus::HandedOver;
        $this->saveAndAssert();
        $this->raise(new GithubHandoverChanged($this->id, $this->status));
    }

    // ----------[ Transformers ]----------

    public function asResource(): GithubHandoverResource
    {
        return GithubHandoverResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The live handover waiting on the code of this digest, whoever asked for it, locked for its handover.
     */
    public static function findWaitingByDigest(string $codeDigest): self|null
    {
        return self::query()->acrossActors()->waitingOn($codeDigest)->lockForUpdate()->first();
    }

    /**
     * The live handover waiting on the code of this digest; none when no handover waits on it.
     *
     * @return Option<self>
     */
    public static function findWaitingOn(string $codeDigest): Option
    {
        $handover = self::query()->acrossActors()->waitingOn($codeDigest)->first();

        return Option::fromValue($handover);
    }

    /**
     * Whether a live handover waits on the code of this digest, so its script may be served.
     */
    public static function isWaitingFor(string $codeDigest): bool
    {
        return self::query()->acrossActors()->waitingOn($codeDigest)->exists();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingOn(Builder $query, string $codeDigest): void
    {
        $query->where('code_digest', $codeDigest)
            ->where('status', GithubHandoverStatus::Waiting)
            ->where('expires_at', '>', CarbonImmutable::now());
    }
}
