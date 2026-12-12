<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The record types the listed domains offer, by the short name of each: Laravel's enforced morph map, filled by the
 * engine's service provider from each domain's recordTypes().
 */
final readonly class RecordTypeRegistry
{
    /**
     * The type name that stands for the record's class.
     */
    public function typeOf(RootModel $record): string
    {
        return $record->getMorphClass();
    }

    /**
     * The class of the records of a type, refusing a type no domain offers.
     *
     * @return class-string<RootModel>
     */
    public function classOf(string $type): string
    {
        $class = Relation::getMorphedModel($type);

        if ($this->isNotRootModel($class)) {
            throw RecordTypeUnknown::for($type);
        }

        return $class;
    }

    /**
     * Whether the class is missing or is no root model.
     *
     * @phpstan-assert-if-false class-string<RootModel> $class
     *
     * @return bool
     */
    private function isNotRootModel(string|null $class = null): bool
    {
        return $class === null || ! Reflector::matchesType($class, RootModel::class);
    }
}
