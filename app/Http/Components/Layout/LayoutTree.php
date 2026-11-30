<?php

declare(strict_types=1);

namespace App\Http\Components\Layout;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\ComponentTree;
use App\Web\Creation\Buildable;

/** A checked tree assembled by a layout recipe. */
final class LayoutTree
{
    /** @use Buildable<LayoutTreeFields> */
    use Buildable;

    /**
     * The most parts one layout holds, its root among them.
     */
    public const int PART_LIMIT = ComponentTree::PART_LIMIT;

    protected const string FIELDS = LayoutTreeFields::class;

    public function __construct(public readonly Component $root)
    {
        new ComponentTree()->total($root, 'root');
    }
}
