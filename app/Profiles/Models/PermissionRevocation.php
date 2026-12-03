<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\RevokedPatternData;
use App\Records\Contracts\ReadableModel;
use App\Shell\Data\CommandClassSet;
use App\Shell\Data\CommandPattern;
use App\Shell\Data\CommandPatternSet;
use App\Shell\Data\CommandPermissions;
use App\Shell\Enums\CommandClass;
use App\Support\ActorReference;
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
        CommandClassSet $classes,
        CommandPatternSet $patterns,
        ActorReference $by,
    ): self {
        $permissionRevocation = new self();
        $permissionRevocation->permission_source = $source;

        $permissionRevocation->revoked_classes = array_map(
            fn (CommandClass $class) => $class->value,
            $classes->classes,
        );

        $revokedPatterns = array_map(
            fn (CommandPattern $pattern) => new RevokedPatternData($pattern->words),
            $patterns->patterns,
        );
        $permissionRevocation->revoked_patterns = RevokedPatternData::collect($revokedPatterns, DataCollection::class);

        $permissionRevocation->revoked_by_type = $by->type;
        $permissionRevocation->revoked_by_id = $by->id;
        $permissionRevocation->revoked_at = CarbonImmutable::now();
        $permissionRevocation->save();

        return $permissionRevocation;
    }

    // ----------[ Queries ]----------

    /**
     * The permissions narrowed by every revocation of their source.
     */
    public static function resolveNarrow(CommandPermissions $permissions): CommandPermissions
    {
        self::query()->ofSource($permissions->source)->chunkById(200, function (
            Collection $revocations,
        ) use (&$permissions): void {
            foreach ($revocations as $revocation) {
                $revokedClasses = array_map(CommandClass::from(...), $revocation->revoked_classes);
                $commandClassSet = CommandClassSet::of(...$revokedClasses);

                $patterns = array_map(
                    fn (RevokedPatternData $pattern) => CommandPattern::ofWords($pattern->words),
                    $revocation->revoked_patterns->items(),
                );

                $commandPatternSet = CommandPatternSet::of(...$patterns);

                $permissions = $permissions->revoking(
                    $commandClassSet,
                    $commandPatternSet,
                );
            }
        });

        return $permissions;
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
}
