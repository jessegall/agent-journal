<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\RevokedPatternData;
use App\Profiles\Resources\PermissionRevocationResource;
use App\Records\Contracts\ReadableModel;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellPattern;
use App\Shell\Data\ShellPatternSet;
use App\Shell\Dtos\ShellPermissions;
use App\Shell\Enums\ShellClass;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
 *
 * @mixin \Eloquent
 */
final class PermissionRevocation extends JournalModel implements ReadableModel
{
    use BoundedReads;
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

    // ----------[ Transformers ]----------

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

    // ----------[ Queries ]----------

    /**
     * The permissions narrowed by every revocation of their source.
     */
    public static function resolveAfterRevocations(ShellPermissions $permissions): ShellPermissions
    {
        $revocations = [];

        // The revocations come a chunk at a time; each narrows the permissions in the order they were made.
        self::query()->ofSource($permissions->source)->chunkById(200, function (Collection $chunk) use (&$revocations): void {
            array_push($revocations, ...$chunk->all());
        });

        $narrowed = $permissions;

        foreach ($revocations as $revocation) {
            $narrowed = $revocation->narrowing($narrowed);
        }

        return $narrowed;
    }

    // ----------[ Scopes ]----------

    /**
     * The revocations of the permission source.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSource(Builder $query, string $source): void
    {
        $query->where('permission_source', $source);
    }

    /**
     * The permissions with this revocation's classes and patterns taken away.
     */
    private function narrowing(ShellPermissions $permissions): ShellPermissions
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
