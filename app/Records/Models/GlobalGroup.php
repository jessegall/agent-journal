<?php

declare(strict_types=1);

namespace App\Records\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Records\Exceptions\GlobalGroupMissing;
use App\Records\Resources\GlobalGroupResource;
use App\Support\Eloquent\Concerns\InsertsAbsentRows;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class GlobalGroup extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRows;
    use Linkable;

    public const string JOURNAL = 'journal';

    // ----------[ Constructors ]----------

    /**
     * Creates the journal's group unless it is there already.
     */
    public static function create(): self
    {
        $group = new self();
        $group->name = self::JOURNAL;
        $group->setAttribute($group->getKeyName(), $group->newUniqueId());
        $group->insertIfAbsent();

        return self::findJournal();
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): GlobalGroupResource
    {
        return GlobalGroupResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * The journal's own group, which numbers:install creates before any numbered record is written.
     */
    public static function findJournal(): self
    {
        return self::query()->named(self::JOURNAL)->firstOr(GlobalGroupMissing::throwing()->named(self::JOURNAL));
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }
}
