<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Concerns\BelongsToOneRoot;
use App\Deprecated\Sharing\Events\SharePreviewConsumed;
use App\Deprecated\Sharing\Exceptions\SharePreviewRefused;
use App\Deprecated\Sharing\Resources\SharePreviewResource;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Sharing\Support\Share\ShareCandidateReader;
use App\Deprecated\Support\Concerns\OrdersById;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\LaravelData\DataCollection;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;

/**
 * @property string $id
 * @property string $owner_user_id
 * @property string $root_type
 * @property string $root_id
 * @property DataCollection<int, ShareSelectedTarget> $selection
 * @property string $share_gateway_configuration_id
 * @property int $configuration_version
 * @property string $checksum
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $consumed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read RecordIdentity $root
 * @property-read ShareGatewayConfiguration $shareGatewayConfiguration
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SharePreview extends JournalModel implements RootModel
{
    use BelongsToOneRoot;
    use Linkable;
    use OrdersById;

    public const int MINUTES_VALID = 10;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selection' => DataCollection::class.':'.ShareSelectedTarget::class,
            'configuration_version' => 'integer',
            'expires_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The owner's preview of a root with the selected linked records, valid for ten minutes from now.
     *
     * @param  list<ShareSelectedTarget>  $selection
     */
    public static function create(
        string $ownerUserId,
        RecordIdentity $root,
        array $selection,
        ShareGatewayConfiguration $configuration,
    ): self {
        $preview = new self();
        $preview->setPreview($ownerUserId, $root, $selection, $configuration);
        $preview->save();

        return $preview;
    }

    // ----------[ Mutations ]----------

    /**
     * Uses the preview once for its owner, after checking it still shows what the owner confirmed: the same selected
     * links and publication versions among the current candidates, under the same configuration version.
     *
     * @return list<ShareSelectedTarget>
     *
     * @throws SharePreviewRefused
     */
    public function consumeFor(
        string $ownerUserId,
        string $digest,
        ShareCandidateReader $current,
        ShareGatewayConfiguration $configuration,
    ): array {
        $this->assertConsumableBy($ownerUserId);

        $records = array_map(fn (ShareSelectedTarget $target) => $target->record->id, $this->selection->items());
        $selection = $current->selection($records);

        $this->assertUnchanged($ownerUserId, $digest, $selection, $configuration);

        $this->consumed_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SharePreviewConsumed($this->id));

        return $selection;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SharePreviewResource
    {
        return SharePreviewResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RecordIdentity, never>
     */
    protected function root(): Attribute
    {
        return Accessor::get(fn () => new RecordIdentity($this->root_type, $this->root_id));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a preview of another owner, one already used, and one that expired.
     *
     * @throws SharePreviewRefused
     */
    private function assertConsumableBy(string $ownerUserId): void
    {
        if ($this->hasDifferentOwner($ownerUserId)) {
            throw SharePreviewRefused::foreign($this->id);
        }

        if ($this->consumed_at !== null) {
            throw SharePreviewRefused::consumed($this->id);
        }

        if (! $this->expires_at->isFuture()) {
            throw SharePreviewRefused::expired($this->id);
        }
    }

    /**
     * Refuses a preview whose digest the caller or the records it shows no longer match.
     *
     * @param  list<ShareSelectedTarget>  $selection
     *
     * @throws SharePreviewRefused
     */
    private function assertUnchanged(
        string $ownerUserId,
        string $digest,
        array $selection,
        ShareGatewayConfiguration $configuration,
    ): void {
        if ($this->hasMismatchedPreviewDigest($digest, $ownerUserId, $selection, $configuration)) {
            throw SharePreviewRefused::changed($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * @param  list<ShareSelectedTarget>  $selection
     */
    private static function digestOf(
        string $ownerUserId,
        RecordIdentity $root,
        array $selection,
        ShareGatewayConfiguration $configuration,
    ): string {
        $targets = array_map(
            fn (ShareSelectedTarget $target) => [
                $target->record->type,
                $target->record->id,
                $target->linkId,
                $target->publicationVersion,
            ],
            $selection,
        );

        $fields = json_encode(
            [$ownerUserId, $root->type, $root->id, $targets, $configuration->id, $configuration->configuration_version],
            JSON_THROW_ON_ERROR,
        );

        return hash('sha256', $fields);
    }

    /**
     * @param  list<ShareSelectedTarget>  $selection
     */
    private function setPreview(
        string $ownerUserId,
        RecordIdentity $root,
        array $selection,
        ShareGatewayConfiguration $configuration,
    ): void {
        $this->owner_user_id = $ownerUserId;
        $this->root_type = $root->type;
        $this->root_id = $root->id;
        $this->selection = ShareSelectedTarget::collect($selection, DataCollection::class);
        $this->share_gateway_configuration_id = $configuration->id;
        $this->configuration_version = $configuration->configuration_version;
        $this->checksum = self::digestOf($ownerUserId, $root, $selection, $configuration);
        $this->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTES_VALID);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ownedBy(Builder $query, string $ownerUserId): void
    {
        $query->where('owner_user_id', $ownerUserId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillOpen(Builder $query): void
    {
        $query->whereNull('consumed_at')->where('expires_at', '>', CarbonImmutable::now());
    }

    /**
     * The share gateway configuration the record belongs to.
     *
     * @return BelongsTo<ShareGatewayConfiguration, $this>
     */
    public function shareGatewayConfiguration(): BelongsTo
    {
        return $this->belongsTo(ShareGatewayConfiguration::class, 'share_gateway_configuration_id');
    }

    private function hasDifferentOwner(string $userId): bool
    {
        return $this->owner_user_id !== $userId;
    }

    /** @param  list<ShareSelectedTarget>  $selection */
    private function hasMismatchedPreviewDigest(
        string $digest,
        string $ownerUserId,
        array $selection,
        ShareGatewayConfiguration $configuration,
    ): bool {
        return $digest !== $this->checksum
            || self::digestOf($ownerUserId, $this->root, $selection, $configuration) !== $this->checksum;
    }
}
