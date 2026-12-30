<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\System;

use App\Engine\Options\Some;
use Domain\Artifacts\Enums\DrawingPart;
use Domain\Artifacts\System\SystemDrawing;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemDrawing::class)]
final class SystemDrawingTest extends EngineTestCase
{
    private const string SCREEN = '<!DOCTYPE html><html><head><style>p{}</style></head><body>'
        .'<header class="ds-top">About it</header>'
        .'<div class="ds-pane" data-theme="light"><div class="ds-pane-label">Light</div>'
        .'<div class="ds-sec-title">Whole</div><div class="ds-drawing"><b>day</b></div><span class="ds-cap">At rest</span></div>'
        .'<div class="ds-pane" data-theme="dark"><div class="ds-drawing"><b>night</b></div></div></body></html>';

    public function test_a_drawing_is_only_the_drawing_of_the_theme(): void
    {
        $cut = new SystemDrawing()->cut(self::SCREEN, DrawingPart::Drawing, new Some('dark'));

        self::assertStringContainsString('<html data-theme="dark">', $cut);
        self::assertStringContainsString('<b>night</b>', $cut);
        self::assertStringNotContainsString('day', $cut);
        self::assertStringNotContainsString('About it', $cut);
    }

    public function test_a_pane_keeps_its_captions_but_no_labels(): void
    {
        $cut = new SystemDrawing()->cut(self::SCREEN, DrawingPart::Pane, new Some('light'));

        self::assertStringContainsString('At rest', $cut);
        self::assertStringContainsString('Whole', $cut);
        self::assertStringNotContainsString('>Light<', $cut);
        self::assertStringNotContainsString('night', $cut);
    }

    public function test_a_preview_without_panes_shows_its_whole_body(): void
    {
        $plain = '<!DOCTYPE html><html><head></head><body><button>Book it</button></body></html>';
        $cut = new SystemDrawing()->cut($plain, DrawingPart::Drawing);

        self::assertStringContainsString('<button>Book it</button>', $cut);
    }
}
