<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\System;

use Domain\Artifacts\System\SystemContent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemContent::class)]
final class SystemContentTest extends EngineTestCase
{
    public function test_the_classes_of_each_selector_are_named_once(): void
    {
        $css = '/* .note{} */ .card:not(.quiet), .row .card{width:.5em;background:url(a.png)}'
            .'@media (min-width:1px){.wide{color:red}} @import url(a.css); .open';

        $this->assertSame(['card', 'quiet', 'row', 'wide'], new SystemContent()->classesOf($css));
    }

    public function test_a_long_selector_without_a_block_is_read_once_and_names_nothing(): void
    {
        $this->assertSame([], new SystemContent()->classesOf(str_repeat('.a', 40_000)));
    }
}
