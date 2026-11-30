<?php

declare(strict_types=1);

namespace App\Support\Layout;

use App\Http\Components\Layout\LayoutPartData;

use App\Http\Components\Component\ComponentTree;
use App\Navigation\Contracts\PresentsLayout;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a declared page's reader answers: one checked tree of catalogue parts under a stable root. It is only made
 * through typed fields, which refuse a tree that breaks the catalogue, so a partly valid layout is never sent.
 */
#[TypeScript]
final class DeclaredLayoutData extends Data implements PresentsLayout
{
    /** @use Buildable<DeclaredLayoutDataFields> */
    use Buildable;

    /**
     * The most parts one layout holds, its root among them.
     */
    public const int PART_LIMIT = ComponentTree::PART_LIMIT;

    protected const string FIELDS = DeclaredLayoutDataFields::class;

    public function __construct(public readonly LayoutPartData $root)
    {
        $root->assertWithinCatalogue();
    }

    public function layout(): self
    {
        return $this;
    }
}
