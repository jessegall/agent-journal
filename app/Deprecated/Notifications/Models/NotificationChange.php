<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Contracts\Prunable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Notifications\Enums\NotificationMutationType;
use App\Deprecated\Notifications\Resources\NotificationChangeResource;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\Concerns\OrdersByCreation;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Notifications\Models\NotificationReceipt;

/**
 * @property string $id
 * @property string $scope_id
 * @property int $version
 * @property string $receipt_id
 * @property NotificationMutationType $mutation_type
 * @property int $sequence
 * @property CarbonImmutable|null $created_at
 * @property-read RecordMetadata $record_metadata
 * @property-read NotificationScope $scope
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('notification_changes')]
final class NotificationChange extends JournalModel implements Prunable
{
    use Linkable;
    use MassPrunable;
    use OrdersByCreation;

    public const ?string UPDATED_AT = null;

    /**
     * How long changes are kept for catching up; an older cursor takes a fresh snapshot instead.
     */
    public const int RETAINED_HOURS = 24;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'mutation_type' => NotificationMutationType::class,
            'sequence' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The change the scope's latest mutation made to the receipt, under the scope's lock.
     */
    public static function create(
        NotificationScope $scope,
        NotificationReceipt $receipt,
        NotificationMutationType $type,
    ): self {
        $change = new self();
        $change->scope_id = $scope->id;
        $change->version = $scope->mutation_version;
        $change->receipt_id = $receipt->id;
        $change->mutation_type = $type;
        $change->sequence = $receipt->sequence;

        $change->save();

        return $change;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): NotificationChangeResource
    {
        return NotificationChangeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The scope's changes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofScope(Builder $query, string $scopeId): void
    {
        $query->where('scope_id', $scopeId);
    }

    /**
     * The changes after the one version, through the other.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function versionedBetween(Builder $query, int $afterVersion, int $throughVersion): void
    {
        $query->where('version', '>', $afterVersion)->where('version', '<=', $throughVersion);
    }

    /**
     * The changes in the order of their version.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inVersionOrder(Builder $query): void
    {
        $query->orderBy('version');
    }

    /**
     * The rows of any of the given ids.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function withAnyId(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('id', $ids);
    }

    /**
     * The changes made before the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function createdBefore(Builder $query, CarbonImmutable $moment): void
    {
        $query->where('created_at', '<', $moment);
    }

    /**
     * The scope the record belongs to.
     *
     * @return BelongsTo<NotificationScope, $this>
     */
    public function scope(): BelongsTo
    {
        return $this->belongsTo(NotificationScope::class, 'scope_id');
    }

    /**
     * The changes older than they are kept; a cursor older than what is left takes a fresh snapshot.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->createdBefore(CarbonImmutable::now()->subHours(self::RETAINED_HOURS));
    }
}
