<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Engine\Testing\Attributes\TerminalMenuTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\TerminalMenus\Offline\InstallDomainMenu;

#[TerminalMenuTest(InstallDomainMenu::class)]
final class InstallDomainMenuTest extends EngineTestCase
{
    public function test_the_domain_field_keeps_what_was_typed_and_shows_why_it_was_refused(): void
    {
        $field = $this->app->make(InstallDomainMenu::class)->toMenuResponse()->sections[1];

        $this->assertSame('domain', $field->field->name);
        $this->assertSame('{state.domain}', $field->field->value->get());
        $this->assertSame('{state.domain_error}', $field->error->get());
    }
}
