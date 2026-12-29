<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\Events\ExtensionVersionAdded;
use App\Engine\Extensions\Models\Concerns\Api\ExtensionRelationApi;
use App\Engine\Extensions\Resources\ExtensionResource;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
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
 * @property-read Collection<int, ExtensionVersion> $versions
 * @property-read int|null $versions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forPackage(string $package)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> otherThan(string $package)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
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
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'facts' => ExtensionFacts::class,
            'title' => ClearableOption::class,
            'data_kept_at' => 'datetime',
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
     * Keeps a version that was looked at; one with the same files is the version it already has.
     */
    public function addVersion(CreateExtensionVersionData $data): ExtensionVersion
    {
        $existing = $this->versions()->where('digest', $data->digest)->first();

        if ($existing instanceof ExtensionVersion) {
            return $existing;
        }

        $version = ExtensionVersion::create($this, $data);

        $this->raise(new ExtensionVersionAdded($this->id, $version->id));

        return $version;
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
     * What the installed version declares; none while none is installed.
     *
     * @return Option<ExtensionFacts>
     */
    public function installedFacts(): Option
    {
        return Option::fromValue($this->facts);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ExtensionResource
    {
        return ExtensionResource::from($this);
    }

    // ----------[ Scopes ]----------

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
     * @param  string  $package
     */
    #[Scope]
    protected function otherThan(Builder $query, string $package): void
    {
        $query->where('package', '<>', $package);
    }
}
