<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\ResumeUnfinishedSetup;

#[Tests(ResumeUnfinishedSetup::class)]
final class ResumeUnfinishedSetupTest extends EngineTestCase
{
    public function test_a_setup_that_stopped_halfway_opens_where_it_stopped(): void
    {
        $this->actor();

        $this->get(route('setup.security'));

        $this->get(route('home'))->assertRedirect(route('setup.security'));
    }

    public function test_a_setup_that_reached_its_last_page_lets_the_journal_open(): void
    {
        $this->actor();

        $this->get(route('setup.security'));
        $this->get(route('setup.done'));

        $response = $this->get(route('home'));

        $this->assertNotSame(route('setup.security'), $response->headers->get('Location'));
    }

    public function test_a_person_who_never_started_a_setup_opens_the_journal(): void
    {
        $this->actor();

        $response = $this->get(route('home'));

        $this->assertNotSame(route('setup.security'), $response->headers->get('Location'));
    }

    public function test_a_setup_page_itself_is_never_sent_elsewhere(): void
    {
        $this->actor();

        $this->get(route('setup.security'));

        $this->get(route('setup.security'))->assertOk();
    }
}
