<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\ClearableOption;
use Illuminate\Database\Eloquent\Model;

/**
 * Plucks columns of a model, of which PHPStan must report the optional ones.
 *
 * @property string $id
 * @property ClearableOption<string> $project_id
 */
final class OptionalColumnPlucks extends Model
{
    /**
     * @param  ModelQuery<self>  $query
     * @return list<mixed>
     */
    public function reported(ModelQuery $query): array
    {
        return [
            $query->pluck('project_id'),
            $query->textsOf('project_id'),
        ];
    }

    /**
     * @param  ModelQuery<self>  $query
     * @return list<mixed>
     */
    public function allowed(ModelQuery $query): array
    {
        return [
            $query->toBase()->pluck('project_id'),
            $query->pluck('id', 'project_id'),
            $query->textsOf('id'),
        ];
    }
}
