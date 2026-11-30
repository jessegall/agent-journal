<?php

declare(strict_types=1);

namespace Tests\Machinery\Web;

use App\Exceptions\LayoutRefused;
use App\Http\Components\Component\ComponentTree;
use App\Http\Components\Stack\Stack;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(ComponentTree::class)]
final class ComponentTreeTest extends TestCase
{
    public function test_children_keep_their_registered_renderers_on_the_wire(): void
    {
        $child = Stack::from(['key' => 'child', 'children' => []]);
        $parent = Stack::from(['key' => 'parent', 'children' => [$child]]);

        $this->app->make(ComponentTree::class)->assertValid($parent);

        $this->assertEquals([
            'key' => 'parent',
            'renderer' => 'core:components/Stack/Stack',
            'children' => [
                ['key' => 'child', 'renderer' => 'core:components/Stack/Stack', 'children' => []],
            ],
        ], $parent->toArray());
    }

    public function test_a_component_refuses_repeated_keys_among_its_children(): void
    {
        $child = Stack::from(['key' => 'child', 'children' => []]);
        $parent = Stack::from(['key' => 'parent', 'children' => [$child, $child]]);
        $this->expectExceptionObject(LayoutRefused::siblingKeyRepeated('parent', 'child'));

        $this->app->make(ComponentTree::class)->assertValid($parent);
    }
}
