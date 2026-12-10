<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Integrations\Enums\GithubHandoverStatus;
use Domain\Integrations\Events\GithubHandoverChanged;
use Domain\Integrations\Resources\GithubHandoverResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An owner's request to connect GitHub with the GitHub CLI's login on a machine: it waits for the script of its one
 * line to hand the login over with its one-time code, of which only a digest is kept.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string|null $code_digest
 * @property GithubHandoverStatus $status
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class GithubHandover extends JournalModel implements RootModel
{
    use BelongsToOneActor;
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

    // ----------[ Getters ]----------

    public function asResource(): GithubHandoverResource
    {
        return GithubHandoverResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function waitingOn(Builder $query, string $codeDigest): void
    {
        $query->where('code_digest', $codeDigest)
            ->where('status', GithubHandoverStatus::Waiting)
            ->where('expires_at', '>', CarbonImmutable::now());
    }
}
