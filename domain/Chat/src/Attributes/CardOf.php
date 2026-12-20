<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Engine\Domains\RootModel;
use Attribute;
use Domain\Chat\Data\RecordCardData;

/**
 * Says whose card it is and what it shows: the model of its records, the class of its data, whether a user can dock the
 * record from its menu, and whether it shows only in a chat that holds a mark of its record.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class CardOf
{
    /**
     * @param  class-string<RootModel>  $model
     * @param  class-string<RecordCardData>  $data
     * @param  bool  $isOfferedForDock
     * @param  bool  $showsOnlyWhereMarked
     */
    public function __construct(
        public string $model,
        public string $data,
        public bool $isOfferedForDock = false,
        public bool $showsOnlyWhereMarked = false,
    ) {}
}
