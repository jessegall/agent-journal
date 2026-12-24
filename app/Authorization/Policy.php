<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Attribute;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Names the record a page, a controller or a tool needs and what it does with it; the policy of that record decides
 * whether the signed-in actor may.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Policy
{
    /**
     * @param  class-string<Model>  $model
     * @param  Authorize  $ability
     */
    public function __construct(public string $model, public Authorize $ability) {}

    /**
     * The record with the id the policy decides about, also one that belongs to another record; none when it is gone.
     *
     * @param  string  $recordId
     * @return Option<Model>
     */
    public function recordWith(string $recordId): Option
    {
        $record = $this->records()->find($recordId);

        return Option::fromValue($record);
    }

    /**
     * @return Builder<covariant Model>
     */
    private function records(): Builder
    {
        $model = $this->model;
        $class = Reflector::of($model);

        if ($class->isSubclassOf(ChildModel::class)) {
            $child = $class->name();

            return $child::queryUnder($child::rootClass()::query());
        }

        return $model::query();
    }
}
