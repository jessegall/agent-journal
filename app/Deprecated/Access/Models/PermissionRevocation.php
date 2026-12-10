<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Models;

use App\Deprecated\Access\Data\RevokedPatternData;
use App\Deprecated\Access\Resources\PermissionRevocationResource;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellPattern;
use App\Deprecated\Shell\Data\ShellPatternSet;
use App\Deprecated\Shell\Dtos\ShellPermission;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string $permission_source
 * @property list<string> $revoked_classes
 * @property DataCollection<int, RevokedPatternData> $revoked_patterns
 * @property string $revoked_by_type
 * @property string $revoked_by_id
 * @property CarbonImmutable $revoked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class PermissionRevocation extends JournalModel implements RootModel
{
    use Linkable;
    use OrdersById;

    /**
     * @return array<string, string>
     *
     * @column revoked_classes list<string>
     */
    protected function casts(): array
    {
        return [
            'revoked_classes' => 'array',
            'revoked_patterns' => DataCollection::class.':'.RevokedPatternData::class,
            'revoked_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(
        string $source,
        ShellClassSet $classes,
        ShellPatternSet $patterns,
        ActorReference $revoker,
    ): self {
        $permissionRevocation = new self();
        $permissionRevocation->setRevocation($source, $classes, $patterns, $revoker);
        $permissionRevocation->save();

        return $permissionRevocation;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PermissionRevocationResource
    {
        return PermissionRevocationResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setRevocation(
        string $source,
        ShellClassSet $classes,
        ShellPatternSet $patterns,
        ActorReference $revoker,
    ): void {
        $this->permission_source = $source;

        $this->revoked_classes = array_map(
            fn (ShellClass $class) => $class->value,
            $classes->classes,
        );

        $revokedPatterns = array_map(
            fn (ShellPattern $pattern) => new RevokedPatternData($pattern->words),
            $patterns->patterns,
        );

        $this->revoked_patterns = RevokedPatternData::collect($revokedPatterns, DataCollection::class);

        $this->revoked_by_type = $revoker->type;
        $this->revoked_by_id = $revoker->id;
        $this->revoked_at = CarbonImmutable::now();
    }

    // ----------[ Scopes ]----------

    /**
     * The revocations of the permission source.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofSource(Builder $query, string $source): void
    {
        $query->where('permission_source', $source);
    }

    /**
     * The permissions with this revocation's classes and patterns taken away.
     */
    public function narrowing(ShellPermission $permissions): ShellPermission
    {
        $revokedClasses = array_map(ShellClass::from(...), $this->revoked_classes);
        $commandClassSet = ShellClassSet::of(...$revokedClasses);

        $patterns = array_map(
            fn (RevokedPatternData $pattern) => ShellPattern::ofWords($pattern->words),
            $this->revoked_patterns->items(),
        );

        $commandPatternSet = ShellPatternSet::of(...$patterns);

        return $permissions->revoking($commandClassSet, $commandPatternSet);
    }
}
