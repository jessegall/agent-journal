<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Records\Resources\GlobalGroupResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class GlobalGroup extends JournalModel implements RootModel
{
    use Linkable;

    public const string JOURNAL = 'journal';

    /**
     * The id of the journal's group: there is one, so it is read by this id.
     */
    public const string JOURNAL_ID = '00000000000000000000000000';

    // ----------[ Constructors ]----------

    /**
     * Creates the journal's group. The caller has asked that it is not there yet.
     */
    public static function create(): self
    {
        $group = new self();
        $group->id = self::JOURNAL_ID;
        $group->name = self::JOURNAL;
        $group->saveAndAssert();

        return $group;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): GlobalGroupResource
    {
        return GlobalGroupResource::from($this);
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

    /**
     * The journal's own group, which holds the numbers every record of the journal takes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function journal(Builder $query): void
    {
        $query->where('name', self::JOURNAL);
    }
}
