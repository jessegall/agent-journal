<?php

declare(strict_types=1);

namespace Domain\Comments\Attributes;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * Says that the records of a model take comments, so their header offers Comment. A model whose text can be commented on
 * takes them on words of that text too.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TakesComments
{
    public function __construct(public bool $isOnText = false) {}

    /**
     * What the model of the record says about its comments; none for a model that takes none.
     *
     * @param  RecordReference  $record
     * @param  RecordTypeRegistry  $recordTypes
     * @return Option<self>
     */
    public static function on(RecordReference $record, RecordTypeRegistry $recordTypes): Option
    {
        return $recordTypes->findClassOf($record->type)->flatMap(
            static fn (string $model): Option => Reflector::of($model)->findAttribute(self::class),
        );
    }
}
