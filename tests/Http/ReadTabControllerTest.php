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

    public function test_a_page_kept_apart_reads_it_and_keeps_its_own_version(): void
    {
        $this->actor();

        $shown = $this->openWhole(route('settings'));
        $shown['version'] .= '-apart';

        $response = $this->reload($shown, 'openChats', route('tab.read'))->assertOk();

        $this->assertSame($shown['version'], $response->json('version'));
    }

    public function test_a_page_of_an_older_version_is_loaded_whole(): void
    {
        $this->actor();

        $shown = [...$this->openWhole(route('settings')), 'version' => 'older'];

        $this->reload($shown, 'openChats', route('tab.read'))->assertConflict();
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
