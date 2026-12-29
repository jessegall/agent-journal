<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Models;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Enums\ExtensionRefusalType;
use App\Engine\Extensions\Models\Concerns\Api\ExtensionVersionRelationApi;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One version of an extension: its files, what it says about itself and why it does not fit. It never changes once
 * checked, but for who approved it and when it was used.
 *
 * @property string $id
 * @property string $extension_id
 * @property string $commit
 * @property string $version
 * @property ClearableOption<string> $made_for
 * @property string $digest
 * @property string $files
 * @property ExtensionFacts $facts
 * @property list<array{type: string, about: string|null}> $refusals
 * @property string|null $approved_by_actor_id
 * @property Carbon|null $approved_at
 * @property Carbon|null $used_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Extension $extension
 *
 * @method static \App\Engine\Domains\ModelQuery<static> expiredLooks()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('extension_versions')]
final class ExtensionVersion extends RootModel implements Prunable
{
    use ExtensionVersionRelationApi;

    /**
     * The setting with how many looks older than a day are still kept.
     */
    public const string KEPT = 'extensions.looks_kept';

    public const int KEPT_DEFAULT = 1;

    /**
     * The versions kept of each extension that were used: the one that runs and the one before.
     */
    private const int USED_KEPT = 2;

    /**
     * @var list<string>
     */
    protected $hidden = ['files'];

    /**
     * {@inheritDoc}
     *
     * @column facts \App\Engine\Extensions\Data\ExtensionFacts
     * @column made_for \App\Engine\Options\ClearableOption<string>
     * @column refusals list<array{type: string, about: string|null}>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'facts' => ExtensionFacts::class,
            'made_for' => ClearableOption::class,
            'refusals' => 'array',
            'approved_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates a version of the extension.
     */
    public static function create(Extension $extension, CreateExtensionVersionData $data): self
    {
        $version = new self();

        $version->fillFromData($data);

        $version->extension_id = $extension->id;

        $version->save();

        return $version;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Extension, $this>
     */
    public function extension(): BelongsTo
    {
        return $this->belongsTo(Extension::class);
    }

    // ----------[ Getters ]----------

    /**
     * Why the version does not fit; empty for one that does.
     *
     * @return list<ExtensionRefusal>
     */
    public function refusalList(): array
    {
        return array_map(
            static fn (array $refusal): ExtensionRefusal => new ExtensionRefusal(
                ExtensionRefusalType::from($refusal['type']),
                Option::fromValue($refusal['about']),
            ),
            $this->refusals,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::query()->expiredLooks()->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ExtensionVersionResource
    {
        return ExtensionVersionResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The versions that may go: a look nobody used that is older than a day, and a used one older than the two that are
     * kept.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expiredLooks(Builder $query): void
    {
        $older = self::query()
            ->selectRaw('id, row_number() over (partition by extension_id order by used_at desc) as place')
            ->whereNotNull('used_at');

        $query->where(static fn (Builder $expired): Builder => $expired
            ->where(static fn (Builder $look): Builder => $look
                ->whereNull('used_at')
                ->where('created_at', '<', now()->subDay()))
            ->orWhereIn('id', static fn ($ids) => $ids
                ->select('id')
                ->fromSub($older, 'used')
                ->where('place', '>', self::USED_KEPT)));
    }
}
