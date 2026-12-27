<?php

declare(strict_types=1);

namespace Tests\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Offline\InstallDomainCheckMenu;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallDomainCheckMenu::class)]
final class InstallDomainCheckMenuTest extends EngineTestCase
{
    public function test_it_says_what_is_wrong_with_the_domain_and_offers_to_look_again_or_go_on(): void
    {
        [, $lead, $list] = $this->app->make(InstallDomainCheckMenu::class)->toMenuResponse()->sections;

        $this->assertSame(['{state.domain_check}', '{state.domain_record}'], $lead->lines);
        $this->assertSame(['again', 'anyway'], array_column($list->items, 'key'));
    }
}
