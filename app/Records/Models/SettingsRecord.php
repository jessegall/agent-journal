<?php

declare(strict_types=1);

namespace App\Records\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\Events\SettingsRevised;
use App\Records\RecordMetadata;
use App\Records\Resources\SettingsRecordResource;
use App\Records\Support\Casts\SettingsDocumentCast;
use App\Settings\Policies\SettingPolicy;
use App\Support\Storage\SettingsDocument;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $owner
 * @property int $revision
 * @property SettingsDocument $document
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[Table('settings_records')]
#[UsePolicy(SettingPolicy::class)]
final class SettingsRecord extends JournalModel implements RootModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'document' => SettingsDocumentCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Makes the owner's empty record at revision 0. The caller has asked, under its lock, that the owner has none.
     */
    public static function create(string $owner): self
    {
        $record = new self();
        $record->owner = $owner;
        $record->revision = 0;
        $record->document = SettingsDocument::empty();
        $record->saveAndAssert();

        return $record;
    }

    /**
     * Whether the settings table exists, which it does not before the first migration.
     */
    public function hasStorage(): bool
    {
        return $this->getConnection()->getSchemaBuilder()->hasTable($this->getTable());
    }

    // ----------[ Mutations ]----------

    /**
     * Stores the changed document as the next revision: one revision for however many entries it changed.
     */
    public function revise(SettingsDocument $document): void
    {
        $this->document = $document;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SettingsRevised($this->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SettingsRecordResource
    {
        return SettingsRecordResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ownedBy(Builder $query, string $owner): void
    {
        $query->where('owner', $owner);
    }

    /**
     * The records of the owners.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $owners
     */
    #[Scope, ResolverNarrowing]
    protected function ofOwners(Builder $query, array $owners): void
    {
        $query->whereIn('owner', $owners);
    }
}
