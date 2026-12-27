<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\Concerns\Api\RepositoryRefusalRelationApi;
use Domain\Integrations\Resources\RepositoryRefusalResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A repository a chat was refused and that GitHub was requested for once with an account, whether it is there or not. So
 * a second refusal on that day costs no request, and the counts at GitHub are the same for both.
 *
 * @property string $id
 * @property string $account_id
 * @property string $inbox_id
 * @property string $repository
 * @property Carbon $created_at
 * @property-read IntegrationAccount $account
 * @property-read Inbox $inbox
 *
 * @method static \App\Engine\Domains\ModelQuery<static> madeBefore(\Illuminate\Support\Carbon $time)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sameAs(IntegrationAccount $account, string $inboxId, \Domain\Integrations\Dto\RepositoryAddress $address)
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('repository_refusals')]
final class RepositoryRefusal extends RootModel implements Prunable
{
    use RepositoryRefusalRelationApi;

    /**
     * The key of the setting that holds how many are kept.
     */
    public const string KEPT = 'integrations.repository_refusals_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 5000;

    /**
     * It is written once, so it has no time of change.
     */
    public const string|null UPDATED_AT = null;

    // ----------[ Mutations ]----------

    /**
     * Keeps that GitHub is requested for the repository; whether that is the first time in a day.
     */
    public static function keep(IntegrationAccount $account, string $inboxId, RepositoryAddress $address): bool
    {
        $old = self::query()->sameAs($account, $inboxId, $address)->madeBefore(Carbon::now()->subDay());

        if ($old->update(['created_at' => Carbon::now()]) === 1) {
            return true;
        }

        return self::query()->insertOrIgnore([
            'id' => Str::lower((string) Str::ulid()),
            'account_id' => $account->id,
            'inbox_id' => $inboxId,
            'repository' => mb_strtolower($address->displayName()),
            'created_at' => Carbon::now(),
        ]) === 1;
    }

    /**
     * Forgets it, as GitHub did not say whether the account reaches the repository.
     */
    public static function forget(IntegrationAccount $account, string $inboxId, RepositoryAddress $address): void
    {
        self::query()->sameAs($account, $inboxId, $address)->delete();
    }

    // ----------[ Relations ]----------

    /**
     * The account GitHub was requested with.
     *
     * @return BelongsTo<IntegrationAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(IntegrationAccount::class, 'account_id');
    }

    /**
     * The inbox of the chat.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RepositoryRefusalResource
    {
        return RepositoryRefusalResource::from($this);
    }

    /**
     * Every one of them, the newest first.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->newestFirst();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the one of the account for the repository in the chat, however its capitals are written.
     *
     * @param  Builder<self>  $query
     * @param  IntegrationAccount  $account
     * @param  string  $inboxId
     * @param  RepositoryAddress  $address
     */
    #[Scope]
    protected function sameAs(
        Builder $query,
        IntegrationAccount $account,
        string $inboxId,
        RepositoryAddress $address,
    ): void {
        $query->where('account_id', $account->id)
            ->where('inbox_id', $inboxId)
            ->where('repository', mb_strtolower($address->displayName()));
    }

    /**
     * Orders them newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * Keeps those from before the time.
     *
     * @param  Builder<self>  $query
     * @param  Carbon  $time
     */
    #[Scope]
    protected function madeBefore(Builder $query, Carbon $time): void
    {
        $query->where('created_at', '<', $time);
    }
}
