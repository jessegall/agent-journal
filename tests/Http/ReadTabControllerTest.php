<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\ReadTabController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;

#[TestSubject(ReadTabController::class)]
final class ReadTabControllerTest extends EngineTestCase
{
    use SwitchesPages;

    public function test_it_sends_only_what_the_request_names_whichever_page_is_shown(): void
    {
        $this->actor();

        $shown = $this->openWhole(route('settings'));
        $response = $this->reload($shown, 'openChats', route('tab.read'))->assertOk();

        $this->assertSame(ReadTabController::COMPONENT, $response->json('component'));
        $this->assertEqualsCanonicalizing(['errors', 'openChats'], array_keys($response->json('props')));
    }

    public function test_a_browser_that_opens_the_address_goes_to_the_first_page(): void
    {
        $this->actor();

        $this->get(route('tab.read'))->assertRedirect('/');
    }

    public function test_nobody_reads_it_without_an_account(): void
    {
        $this->withExceptionHandling()->get(route('tab.read'))->assertRedirect(route('login'));
    }
}
