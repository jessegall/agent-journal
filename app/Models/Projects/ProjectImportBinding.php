<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Connections\ProjectImportBound;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Projects\Values\RepositoryBinding;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * The account an import reads its repository through, with the issuer, the provider account and the instance it was
 * approved for, kept apart from any secret. It never changes once the import is reserved.
 *
 * @property string $import_id
 * @property string $integration_account_id
 * @property string $issuer
 * @property string $subject_id
 * @property string $instance
 * @property-read RepositoryBinding $repository_binding
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('project_import_bindings')]
final class ProjectImportBinding extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public $incrementing = false;

    protected $primaryKey = 'import_id';

    protected $keyType = 'string';

    // ----------[ Constructors ]----------

    public static function create(ProjectImport $import, RepositoryBinding $binding): void
    {
        $row = new self();
        $row->import_id = $import->id;
        $row->integration_account_id = $binding->accountId;
        $row->issuer = $binding->issuer;
        $row->subject_id = $binding->subjectId;
        $row->instance = $binding->instance;
        $row->saveAndAssert();
        $row->raise(new ProjectImportBound($import->id, $binding->accountId));
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RepositoryBinding, never>
     */
    protected function repositoryBinding(): Attribute
    {
        return Accessor::get(fn () => new RepositoryBinding(
            $this->integration_account_id,
            $this->issuer,
            $this->subject_id,
            $this->instance,
        ));
    }

    // ----------[ Queries ]----------

    /**
     * @return list<self>
     */
    public static function findOfImport(string $importId): array
    {
        return array_values(self::query()->whereKey($importId)->limit(1)->get()->all());
    }
}
