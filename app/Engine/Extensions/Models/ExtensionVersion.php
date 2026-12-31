<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Dto\HandedOverExtension;
use App\Engine\Extensions\Enums\ExtensionRefusalType;
use App\Engine\Extensions\Events\ExtensionDataChanged;
use App\Engine\Extensions\Events\ExtensionInstallRequested;
use App\Engine\Extensions\Exceptions\ExtensionInstallRefused;
use App\Engine\Extensions\Exceptions\ExtensionYesRefused;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\Models\Concerns\Api\ExtensionVersionRelationApi;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Extensions\Resources\ExtensionVersionResource;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Carbon\CarbonImmutable;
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
 * @property ClearableOption<string> $followed_branch
 * @property ClearableOption<string> $read_account_id
 * @property ClearableOption<string> $read_actor_id
 * @property-read Extension $extension
 *
 * @method static \App\Engine\Domains\ModelQuery<static> expiredLooks()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notNeeded()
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
     * @column read_account_id \App\Engine\Options\ClearableOption<string>
     * @column read_actor_id \App\Engine\Options\ClearableOption<string>
     * @column followed_branch \App\Engine\Options\ClearableOption<string>
     * @column refusals list<array{type: string, about: string|null}>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'facts' => ExtensionFacts::class,
            'made_for' => ClearableOption::class,
            'read_account_id' => ClearableOption::class,
            'read_actor_id' => ClearableOption::class,
            'followed_branch' => ClearableOption::class,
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

    // ----------[ Mutations ]----------

    /**
     * Uses the yes of the version and gives its files; refused without an owner's yes that still holds, or when it does
     * not fit.
     *
     * @param  CarbonImmutable  $now
     * @param  JournalOwners  $owners
     * @return HandedOverExtension
     *
     * @throws ExtensionYesRefused
     */
    public function handOver(CarbonImmutable $now, JournalOwners $owners): HandedOverExtension
    {
        $this->assertOwnersYes($owners);

        $this->assertYesHolds($now);

        $package = $this->extension->package;
        $name = ExtensionName::of($package)->getOrThrow(ExtensionYesRefused::doesNotFit());

        $this->used_at = Carbon::instance($now);

        $this->save();

        // A version looked at before facts named its domains has the one that follows from its package.
        $domains = $this->facts->domains === [] ? [$name->domainClass()] : $this->facts->domains;

        return new HandedOverExtension(
            $package,
            $this->extension->key,
            $domains,
            $this->commit,
            $this->digest,
            ExtensionFiles::unpack($this->files),
        );
    }

    /**
     * Keeps why the version does not fit the journal of now, in place of what the look before gave.
     *
     * @param  list<array{type: string, about: string|null}>  $refusals
     * @return self
     */
    public function keepRefusals(array $refusals): self
    {
        $this->refusals = $refusals;

        $this->save();

        return $this;
    }

    /**
     * Keeps whose account read the same files now.
     */
    public function keepReader(CreateExtensionVersionData $data): self
    {
        $this->read_account_id = $data->readAccountId;
        $this->read_actor_id = $data->readActorId;

        $this->save();

        return $this;
    }

    /**
     * Keeps the tables and sequences the version made, also as what the extension declares while installed.
     *
     * @param  list<string>  $tables
     * @return self
     */
    public function keepTables(array $tables): self
    {
        $this->facts = $this->facts->withTables($tables);

        $this->save();

        $this->extension->keepInstalled($this->facts, new Some($this));

        $this->raise(new ExtensionDataChanged($this->extension_id));

        return $this;
    }

    /**
     * Notes who approved this version and when; each yes is for one install.
     */
    public function approve(Actor $actor): void
    {
        $this->assertInstallable();

        $this->approved_by_actor_id = $actor->actorId();
        $this->approved_at = now();

        $this->save();

        $this->raise(new ExtensionInstallRequested($this->extension_id, $this->id));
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
     * Whose accounts read its repository again: who read it, else who installed it, else who added the extension.
     */
    public function readerActorId(Extension $extension): string
    {
        return $this->read_actor_id->getOrElse($this->approved_by_actor_id ?? $extension->added_by_actor_id);
    }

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

    // ----------[ Predicates ]----------

    /**
     * Whether a yes from the last hour is not used yet.
     */
    private function hasOpenYes(CarbonImmutable $now): bool
    {
        $approved = $this->approved_at;

        return $this->approved_by_actor_id !== null
            && $approved !== null
            && $approved->gt($now->subHour())
            && ($this->used_at === null || $this->used_at->lt($approved));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a yes that no owner gave.
     */
    private function assertOwnersYes(JournalOwners $owners): void
    {
        if (! in_array($this->approved_by_actor_id, $owners->ids(), true)) {
            throw ExtensionYesRefused::noOpenYes();
        }
    }

    /**
     * Only a version that fits the journal, and is not older than the data already made, is installed.
     *
     * @throws ExtensionInstallRefused
     */
    private function assertInstallable(): void
    {
        if ($this->refusals !== []) {
            throw ExtensionInstallRefused::doesNotFit();
        }

        if ($this->extension->hasDataNewerThan($this->facts->migrations)) {
            throw ExtensionInstallRefused::olderThanData();
        }
    }

    /**
     * A yes holds for an hour and for one hand-over, and only for a version that fits.
     *
     * @param  CarbonImmutable  $now
     *
     * @throws ExtensionYesRefused
     */
    private function assertYesHolds(CarbonImmutable $now): void
    {
        if ($this->refusals !== []) {
            throw ExtensionYesRefused::doesNotFit();
        }

        if (! $this->hasOpenYes($now)) {
            throw ExtensionYesRefused::noOpenYes();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * The versions that may go: of those nothing needs, a look nobody used that is older than a day, and a used one older
     * than the two that are kept.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expiredLooks(Builder $query): void
    {
        $older = self::query()
            ->selectRaw('id, row_number() over (partition by extension_id order by used_at desc) as place')
            ->notNeeded()
            ->whereNotNull('used_at');

        $query->notNeeded()->where(self::unusedOrOld(?, $older));
    }

    /**
     * Those that are not installed and have no yes of the last day, which its hand-over and build take place within.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notNeeded(Builder $query): void
    {
        $installed = Extension::query()->whereNotNull('installed_version_id')->select('installed_version_id');

        $query->whereNotIn('id', $installed)
            ->where(static fn (Builder $yes): Builder => $yes
                ->whereNull('approved_at')
                ->orWhere('approved_at', '<', now()->subDay()));
    }

    /**
     * Narrows the looks to those never used for a day and those used before the newest ones.
     *
     * @param  Builder<self>  $expired
     * @param  Builder<self>  $older
     */
    private static function unusedOrOld(Builder $expired, Builder $older): void
    {
        $expired
            ->where(self::neverUsed(...))
            ->orWhereIn('id', self::beyondKept(?, $older));
    }

    /**
     * Narrows the looks to those nobody used since a day before now.
     *
     * @param  Builder<self>  $look
     */
    private static function neverUsed(Builder $look): void
    {
        $look->whereNull('used_at')->where('created_at', '<', now()->subDay());
    }

    /**
     * Selects the used looks past the number that is kept.
     *
     * @param  \Illuminate\Database\Query\Builder  $ids
     * @param  Builder<self>  $older
     */
    private static function beyondKept(\Illuminate\Database\Query\Builder $ids, Builder $older): void
    {
        $ids->select('id')->fromSub($older, 'used')->where('place', '>', self::USED_KEPT);
    }
}
