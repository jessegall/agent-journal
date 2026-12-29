<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\DrawnCount;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Still\ScreenNotShown;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DrawnCount::class)]
final class DrawnCountTest extends EngineTestCase
{
    use WritesScreens;

    /**
     * @return array<string, array{NotShownReason, string}>
     */
    public static function drawings(): array
    {
        $deep = '';

        foreach (range(1, 8) as $at) {
            $deep .= '<marker id="m'.$at.'"><path d="M0 0L1 1" marker-end="url(#m'.($at + 1).')"/></marker>';
        }

        $symbol = '<symbol id="s">'.str_repeat('<rect/>', 1000).'</symbol>';
        $marker = '<marker id="m"><rect/><rect/><rect/></marker>';
        $line = '<polyline points="'.str_repeat('1,1 ', 20_000).'" marker-mid="url(#m)"/>';

        return [
            'markers eight deep' => [
                NotShownReason::DrawsItself,
                '<svg>'.$deep.'<path d="M0 0" marker-end="url(#m1)"/></svg>',
            ],
            'a marker from a group around the named one' => [
                NotShownReason::DrawsItself,
                '<svg><g marker-end="url(#m)">'.$marker.'<path d="M0 0"/></g></svg>',
            ],
            'a marker given by the style of the line in a marker' => [
                NotShownReason::DrawsItself,
                '<svg><marker id="a"><path style="marker-end:url(#a)"/></marker><path marker-end="url(#a)"/></svg>',
            ],
            'a symbol that holds a use' => [
                NotShownReason::DrawsItself,
                '<svg><symbol id="a"></symbol><symbol id="b"><use href="#a"/></symbol><use href="#b"/></svg>',
            ],
            'a clip inside a clip' => [
                NotShownReason::DrawsItself,
                '<svg><clipPath id="a"><rect clip-path="url(#b)"/></clipPath><clipPath id="b"><rect/></clipPath>'
                .'<rect clip-path="url(#a)"/></svg>',
            ],
            'a use of a thousand shapes eight hundred times' => [
                NotShownReason::TooMuchDrawn,
                '<svg>'.$symbol.str_repeat('<use href="#s"/>', 800).'</svg>',
            ],
            'a line with a marker at each point' => [NotShownReason::TooMuchDrawn, '<svg>'.$marker.$line.'</svg>'],
        ];
    }

    #[DataProvider('drawings')]
    public function test_what_would_draw_for_ever_or_too_much_is_refused(NotShownReason $reason, string $html): void
    {
        $this->expectExceptionObject(new ScreenNotShown($reason));

        $this->written($html);
    }

    public function test_a_symbol_with_a_gradient_and_an_arrow_at_an_end_are_drawn(): void
    {
        $screen = $this->written(
            '<svg><linearGradient id="g"></linearGradient><symbol id="s"><rect fill="url(#g)"/></symbol>'
            .'<marker id="m"><path d="M0 0"/></marker><use href="#s"/><line marker-end="url(#m)"/></svg>',
        );

        $this->assertStringContainsString('<use href="#s"></use><line marker-end="url(#m)"></line>', $screen->html);
    }

    public function test_a_use_names_only_a_symbol(): void
    {
        $screen = $this->written('<svg><g id="a"></g><use href="#a"/></svg>');

        $this->assertStringContainsString('<use></use>', $screen->html);
        $this->assertSame([['use_symbol']], $this->leftOut($screen));
    }
}
