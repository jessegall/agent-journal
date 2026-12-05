<?php

declare(strict_types=1);

namespace App\Http\Pages\Props;

use Inertia\MergeProp;

/**
 * A prop the client merges deeply into what it holds, so a page property can say so by its type, as
 * DeepMergeValue|list<TaskListItemData>; Inertia itself only marks a MergeProp deep after it is made.
 */
final class DeepMergeValue extends MergeProp
{
    public function __construct(mixed $value)
    {
        parent::__construct($value);
        $this->deepMerge();
    }
}
