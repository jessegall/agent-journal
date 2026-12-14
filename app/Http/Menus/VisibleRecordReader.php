<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Engine\Reflection\Reflector;
use App\Http\Menus\Contracts\RestrictedRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * Finds one record the actor may see; none for a record of an unknown type, one that is gone, or one the actor is not
 * allowed to see.
 */
final readonly class VisibleRecordReader
{
    public function __construct(private RecordTypeRegistry $types) {}

    /**
     * The record the reference names, as the actor may see it.
     *
     * @param  RecordReference  $reference
     * @param  Actor  $actor
     * @return Option<Model>
     */
    public function find(RecordReference $reference, Actor $actor): Option
    {
        return $this->types->findClassOf($reference->type)->flatMap(static fn (string $class): Option => Option::fromValue(self::queryFor($class, $actor)->find($reference->id)));
    }

    /**
     * The records of the class the actor may see: only those a restricted record lets the actor see.
     *
     * @param  class-string<Model>  $class
     * @param  Actor  $actor
     * @return Builder<covariant Model>
     */
    private static function queryFor(string $class, Actor $actor): Builder
    {
        if (Reflector::of($class)->implements(RestrictedRecord::class)) {
            /** @var class-string<RestrictedRecord> $restricted */
            $restricted = $class;

            return $restricted::visibleTo($actor);
        }

        return $class::query();
    }
}
