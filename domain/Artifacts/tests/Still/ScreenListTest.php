<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\ScreenList;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenList::class)]
final class ScreenListTest extends EngineTestCase
{
    public function test_no_name_that_may_never_stay_is_on_the_list(): void
    {
        $elements = [...ScreenList::HTML_ELEMENTS, ...ScreenList::SVG_ELEMENTS];

        $attributes = [
            ...ScreenList::ATTRIBUTES,
            ...ScreenList::SVG_PLAIN_ATTRIBUTES,
            ...ScreenList::SVG_STYLE_ATTRIBUTES,
            ...array_merge(...array_values(ScreenList::HTML_ATTRIBUTES)),
        ];

        $never = [
            'script',
            'link',
            'meta',
            'base',
            'iframe',
            'object',
            'embed',
            'noscript',
            'template',
            'math',
            'img',
            'foreignObject',
            'image',
            'style',
            'filter',
            'animate',
            'animateTransform',
            'animateMotion',
            'set',
        ];

        $neverOn = [
            'href',
            'src',
            'srcset',
            'action',
            'formaction',
            'ping',
            'background',
            'name',
            'autofocus',
            'accesskey',
        ];

        $leading = array_filter($attributes, str_starts_with(?, 'on'));

        $this->assertSame([], array_values(array_intersect($elements, $never)));
        $this->assertSame([], array_values(array_intersect($attributes, $neverOn)));
        $this->assertSame([], array_values($leading));
        $this->assertSame([], array_values(array_intersect(ScreenList::CSS_RULES, ['import'])));

        $this->assertSame([], array_values(array_intersect(
            ScreenList::CSS_FUNCTIONS,
            [...ScreenList::CSS_ADDRESS_FUNCTIONS, 'url'],
        )));

        $this->assertSame([], array_values(array_intersect(ScreenList::FIELD_TYPES, ['password', 'file', 'hidden'])));
    }
}
