<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Domains\ChildModel;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Models\Concerns\Api\PluginFindingRelationApi;
use Domain\Plugins\Resources\PluginFindingResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * One finding of a check run: the rule, the place in a file and what the checker says about it. The database keeps the
 * folder it is counted by.
 *
 * @property string $id
 * @property string $run_id
 * @property int $position
 * @property string $rule
 * @property string $path
 * @property int $line
 * @property string $text
 * @property string $folder
 * @property-read \Domain\Plugins\Models\PluginCheckRun $root
 * @method static \App\Engine\Domains\ModelQuery<static> byPlace()
 * @method static \App\Engine\Domains\ModelQuery<static> fitting(\Domain\Plugins\Dto\FindingFilter $filter)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> within(list<string> $places)
 * @mixin \Eloquent
 */
#[Table('plugin_findings')]
final class PluginFinding extends ChildModel
{
    use PluginFindingRelationApi;

    /**
     * The folder of the files that stand in none.
     */
    public const string NO_FOLDER = '.';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'line' => 'integer',
        ];
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<PluginCheckRun, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(PluginCheckRun::class, 'run_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginFindingResource
    {
        return PluginFindingResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the findings the filter leaves.
     *
     * @param  Builder<self>  $query
     * @param  FindingFilter  $filter
     */
    #[Scope]
    protected function fitting(Builder $query, FindingFilter $filter): void
    {
        foreach ($filter->rule as $rule) {
            $query->where('rule', $rule);
        }

        foreach ($filter->folder as $folder) {
            $query->where('folder', $folder);
        }

        foreach ($filter->files as $files) {
            $query->whereIn('path', $files);
        }

        foreach ($filter->places as $places) {
            $query->within($places);
        }
    }

    /**
     * Keeps the findings in the files, and in all files of the folders.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $places
     */
    #[Scope]
    protected function within(Builder $query, array $places): void
    {
        $query->where(static function (Builder $within) use ($places): void {
            $within->whereIn('path', $places);

            foreach ($places as $place) {
                $within->orWhereLike('path', addcslashes($place, '\\%_').'/%', caseSensitive: true);
            }

            if (in_array(self::NO_FOLDER, $places, true)) {
                $within->orWhere('folder', self::NO_FOLDER);
            }
        });
    }

    /**
     * Orders the findings by file and line.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byPlace(Builder $query): void
    {
        $query->orderBy('path')->orderBy('line')->orderBy('position');
    }
}
