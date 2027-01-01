<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Domains\RootModel;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionRemovalData;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\Dto\HandedOverRemoval;
use App\Engine\Extensions\Events\ExtensionDataChanged;
use App\Engine\Extensions\Events\ExtensionNewestVersionNoted;
use App\Engine\Extensions\Events\ExtensionRemovalRequested;
use App\Engine\Extensions\Events\ExtensionVersionAdded;
use App\Engine\Extensions\Exceptions\ExtensionYesRefused;
use App\Engine\Extensions\ExtensionRemovalCheck;
use App\Engine\Extensions\ExtensionTableName;
use App\Engine\Extensions\Models\Concerns\Api\ExtensionRelationApi;
use App\Engine\Extensions\Resources\ExtensionResource;
use App\Engine\Git\Dto\RepositoryVersion;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Events\RecordTypesDeleted;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * An extension, known by its package: where it comes from, who added it, and what the installed version declares.
 *
 * @property string $id
 * @property string $package
 * @property string $key
 * @property ClearableOption<string> $title
 * @property string $address
 * @property string $added_by_actor_id
 * @property ExtensionFacts|null $facts
 * @property Carbon|null $data_kept_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $removal_approved_by_actor_id
 * @property Carbon|null $removal_approved_at
 * @property Carbon|null $removal_used_at
 * @property bool $removal_deletes_data
 * @property bool $removal_backs_up
 * @property string|null $installed_version_id
 * @property ClearableOption<string> $newest_commit
 * @property ClearableOption<string> $newest_version
 * @property Carbon|null $newest_looked_at
 * @property Carbon|null $newest_tried_at
 * @property bool $newest_unreachable
 * @property-read Collection<int, ExtensionVersion> $versions
 * @property-read int|null $versions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> dueForLook(list<string> $packages, \Carbon\CarbonImmutable $before)
 * @method static \App\Engine\Domains\ModelQuery<static> forPackage(string $package)
 * @method static \App\Engine\Domains\ModelQuery<static> forPackages(list<string> $packages)
 * @method static \App\Engine\Domains\ModelQuery<static> listed(list<string> $packages, list<string> $ids)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> otherThan(string $package)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withTool(string $tool)
 *
 * @mixin \Eloquent
 */
#[Table('extensions')]
final class Extension extends RootModel
{
    use ExtensionRelationApi;

    /**
     * {@inheritDoc}
     *
     * @column facts \App\Engine\Extensions\Data\ExtensionFacts|null
     * @column title \App\Engine\Options\ClearableOption<string>
     * @column newest_commit \App\Engine\Options\ClearableOption<string>
     * @column newest_version \App\Engine\Options\ClearableOption<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'facts' => ExtensionFacts::class,
            'title' => ClearableOption::class,
            'newest_commit' => ClearableOption::class,
            'newest_version' => ClearableOption::class,
            'newest_looked_at' => 'datetime',
            'newest_tried_at' => 'datetime',
            'data_kept_at' => 'datetime',
            'removal_approved_at' => 'datetime',
            'removal_used_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the extension at its first look.
     */
    public static function create(CreateExtensionData $data): self
    {
        $extension = new self();

        $extension->fillFromData($data);

        $extension->save();

        return $extension;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps a version that was looked at; one with the same files is the version it already has, judged anew.
     */
    public function addVersion(CreateExtensionVersionData $data): ExtensionVersion
    {
        $existing = $this->versions()->where('digest', $data->digest)->first();

        if ($existing instanceof ExtensionVersion) {
            return $existing->keepRefusals($data->refusals)->keepReader($data);
        }

        $version = ExtensionVersion::create($this, $data);

        $this->raise(new ExtensionVersionAdded($this->id, $version->id));

        return $version;
    }

    /**
     * Keeps what the installed version declares, and which version that is.
     *
     * @param  ExtensionFacts  $facts
     * @param  Option<ExtensionVersion>  $version
     * @return self
     */
    public function keepInstalled(ExtensionFacts $facts, Option $version = new None()): self
    {
        foreach ($version as $installed) {
            $this->installed_version_id = $installed->id;

            // What the last look found may be older than what was installed now, so it is looked at anew.
            $this->newest_commit->clear();
            $this->newest_version->clear();

            $this->newest_looked_at = null;
        }

        $this->facts = $facts;
        $this->data_kept_at = null;
        $this->removal_deletes_data = false;

        $this->save();

        return $this;
    }

    /**
     * Keeps the newest version a look found.
     */
    public function noteNewestVersion(RepositoryVersion $newest, CarbonImmutable $now): void
    {
        $this->newest_commit = new Some($newest->commit);
        $this->newest_version = new Some($newest->name);
        $this->newest_looked_at = Carbon::instance($now);
        $this->newest_tried_at = Carbon::instance($now);
        $this->newest_unreachable = false;

        $this->saveLook();
    }

    /**
     * Notes a look the repository did not answer; only one a user pressed for says so.
     */
    public function noteUnreachable(bool $isPressed, CarbonImmutable $now): void
    {
        $this->newest_tried_at = Carbon::instance($now);

        if ($isPressed) {
            $this->newest_unreachable = true;
        }

        $this->saveLook();
    }

    /**
     * Notes who approved uninstalling the extension, and what goes with it; refused unless it may be uninstalled.
     *
     * @param  Actor  $actor
     * @param  ExtensionRemovalData  $removal
     * @param  ExtensionRemovalCheck  $check
     */
    public function approveUninstall(Actor $actor, ExtensionRemovalData $removal, ExtensionRemovalCheck $check): void
    {
        $check->assertMayUninstall($this);

        $this->approveRemoval($actor, $removal);
    }

    /**
     * Notes who approved deleting the data the extension left behind; refused unless it may be deleted.
     *
     * @param  Actor  $actor
     * @param  ExtensionRemovalData  $removal
     * @param  ExtensionRemovalCheck  $check
     */
    public function approveDeletion(Actor $actor, ExtensionRemovalData $removal, ExtensionRemovalCheck $check): void
    {
        $check->assertMayDelete($this);

        $this->approveRemoval($actor, $removal);
    }

    /**
     * Uses the yes to a removal and gives what the updater needs; refused without one of an owner from the last hour.
     *
     * @param  CarbonImmutable  $now
     * @param  JournalOwners  $owners
     * @return HandedOverRemoval
     *
     * @throws ExtensionYesRefused
     */
    public function handOverRemoval(CarbonImmutable $now, JournalOwners $owners): HandedOverRemoval
    {
        $this->assertOwnersRemovalYes($now, $owners);

        $this->removal_used_at = Carbon::instance($now);

        $this->save();

        return new HandedOverRemoval($this->package, $this->key, $this->removal_deletes_data, $this->removal_backs_up);
    }

    /**
     * Notes that the data is kept, unless it was deleted already; refused while the extension is installed.
     *
     * @param  CarbonImmutable  $now
     * @param  ExtensionRemovalCheck  $check
     * @return self
     */
    public function keepData(CarbonImmutable $now, ExtensionRemovalCheck $check): self
    {
        $check->assertNotInstalled($this);

        if ($this->hasDeletedData()) {
            return $this;
        }

        $this->data_kept_at = Carbon::instance($now);

        $this->save();

        $this->raise(new ExtensionDataChanged($this->id));

        return $this;
    }

    /**
     * Notes that the data is gone, with the records of the types it had.
     *
     * @param  list<string>  $types
     * @return self
     */
    public function dataDeleted(array $types): self
    {
        $this->facts = $this->facts?->withTables([]);
        $this->data_kept_at = null;
        $this->removal_approved_by_actor_id = null;
        $this->removal_approved_at = null;
        $this->removal_used_at = null;

        $this->save();

        $this->raise(new ExtensionDataChanged($this->id));
        $this->raise(new RecordTypesDeleted($types));

        return $this;
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ExtensionVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ExtensionVersion::class);
    }

    // ----------[ Getters ]----------

    /**
     * The tag the last look found newest, or the commit when it found none; none before a look.
     *
     * @return Option<string>
     */
    public function newestRevision(): Option
    {
        $name = $this->newest_version->getOrElse('');

        return $this->newest_commit->map(static fn (string $commit): string => Str::startsWith($commit, $name)
            ? $commit
            : $name);
    }

    /**
     * Whether the last look found another commit than this one.
     */
    public function hasNewerThan(string $commit): bool
    {
        return $this->newest_commit->filter(static fn (string $newest): bool => $newest !== $commit)->isDefined();
    }

    /**
     * The version installed last with success; none before the first install.
     *
     * @return Option<ExtensionVersion>
     */
    public function installedVersion(): Option
    {
        return $this->versions()->whereKey($this->installed_version_id)->option();
    }

    /**
     * What the installed version declares; none while none is installed.
     *
     * @return Option<ExtensionFacts>
     */
    public function installedFacts(): Option
    {
        return Option::fromValue($this->facts);
    }

    /**
     * The tables of its installed version that stand in its own name.
     *
     * @return list<string>
     */
    public function plainTableNames(): array
    {
        $facts = $this->installedFacts();
        $tables = $facts->map(static fn (ExtensionFacts $found): array => $found->tables)->getOrElse([]);

        return array_values(array_filter($tables, ExtensionTableName::isPlainNameOf(?, $this->key)));
    }

    /**
     * The id of the extension that owns each plain table name.
     *
     * @param  iterable<self>  $extensions
     * @return array<string, string>
     */
    #[KeyedByName('the table name')]
    public static function ownersOfTables(iterable $extensions): array
    {
        $owners = [];

        foreach ($extensions as $extension) {
            foreach ($extension->plainTableNames() as $name) {
                $owners[$name] = $extension->id;
            }
        }

        return $owners;
    }

    /**
     * Whether its data stayed behind when it was uninstalled: it is noted as kept, or tables still stand in its name.
     */
    public function hasKeptData(): bool
    {
        return $this->data_kept_at !== null || $this->installedFacts()
            ->filter(static fn (ExtensionFacts $facts): bool => $facts->tables !== [])
            ->isDefined();
    }

    /**
     * Whether its kept data was made by a migration that is not among these.
     *
     * @param  list<string>  $migrations
     * @return bool
     */
    public function hasDataNewerThan(array $migrations): bool
    {
        return $this->hasKeptData() && $this->installedFacts()
            ->filter(static fn (ExtensionFacts $facts): bool => array_diff($facts->migrations, $migrations) !== [])
            ->isDefined();
    }

    /**
     * Whether a yes to deleting its data was handed over.
     */
    public function mayBeDeleted(): bool
    {
        return $this->removal_deletes_data && $this->removal_used_at !== null;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ExtensionResource
    {
        return ExtensionResource::from($this);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the yes to deleting its data was carried out, which alone takes a yes off an extension.
     */
    private function hasDeletedData(): bool
    {
        return $this->removal_deletes_data && $this->removal_approved_at === null;
    }

    /**
     * Whether a yes to a removal from the last hour is not used yet.
     */
    private function hasOpenRemovalYes(CarbonImmutable $now): bool
    {
        $approved = $this->removal_approved_at;

        return $approved !== null && $approved->gt($now->subHour()) && $this->removal_used_at === null;
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a removal without a yes of an owner that still holds.
     */
    private function assertOwnersRemovalYes(CarbonImmutable $now, JournalOwners $owners): void
    {
        $isOwnersYes = in_array($this->removal_approved_by_actor_id, $owners->ids(), true);

        if (! $isOwnersYes || ! $this->hasOpenRemovalYes($now)) {
            throw ExtensionYesRefused::noOpenYes();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Saves a look, and says so when what a page shows of it changed.
     */
    private function saveLook(): void
    {
        $this->save();

        if ($this->wasChanged(['newest_commit', 'newest_unreachable'])) {
            $this->raise(new ExtensionNewestVersionNoted($this->id));
        }
    }

    /**
     * Keeps the yes to a removal; each yes is for one removal.
     */
    private function approveRemoval(Actor $actor, ExtensionRemovalData $removal): void
    {
        $this->removal_approved_by_actor_id = $actor->actorId();
        $this->removal_approved_at = now();
        $this->removal_used_at = null;
        $this->removal_deletes_data = $removal->deletesData;
        $this->removal_backs_up = $removal->backsUp;

        $this->save();

        $this->raise(new ExtensionRemovalRequested($this->id));
    }

    // ----------[ Scopes ]----------

    /**
     * The installed one that waited longest among those not successfully looked at since the moment.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $packages
     * @param  CarbonImmutable  $before
     */
    #[Scope]
    protected function dueForLook(Builder $query, array $packages, CarbonImmutable $before): void
    {
        $query->whereIn('package', $packages)
            ->whereNotNull('installed_version_id')
            ->where(static fn (Builder $due): Builder => $due
                ->whereNull('newest_looked_at')
                ->orWhere('newest_looked_at', '<', $before))
            ->orderByRaw('newest_tried_at asc nulls first')
            ->orderBy('package')
            ->limit(1);
    }

    /**
     * @param  Builder<self>  $query
     * @param  string  $package
     */
    #[Scope]
    protected function forPackage(Builder $query, string $package): void
    {
        $query->where('package', $package);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $packages
     */
    #[Scope]
    protected function forPackages(Builder $query, array $packages): void
    {
        $query->whereIn('package', $packages);
    }

    /**
     * Those a list shows: the installed packages, those whose data is kept and those with these ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $packages
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function listed(Builder $query, array $packages, array $ids): void
    {
        $query->where(static fn (Builder $any): Builder => $any
            ->whereIn('package', $packages)
            ->orWhereNotNull('data_kept_at')
            ->orWhereJsonLength('facts->tables', '>', 0)
            ->orWhereIn('id', $ids));
    }

    /**
     * Those whose installed version declared a tool of the name.
     *
     * @param  Builder<self>  $query
     * @param  string  $tool
     */
    #[Scope]
    protected function withTool(Builder $query, string $tool): void
    {
        $query->whereJsonContains('facts->tools', $tool);
    }

    /**
     * @param  Builder<self>  $query
     * @param  string  $package
     */
    #[Scope]
    protected function otherThan(Builder $query, string $package): void
    {
        $query->where('package', '<>', $package);
    }
}
