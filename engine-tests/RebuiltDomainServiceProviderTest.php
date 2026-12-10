<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Domains\RebuiltDomainServiceProvider;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\Schema;

#[EngineTest(RebuiltDomainServiceProvider::class)]
final class RebuiltDomainServiceProviderTest extends EngineTestCase
{
    public function test_the_listed_domains_bring_their_tables(): void
    {
        $this->assertTrue(Schema::hasTable('actors'));
        $this->assertTrue(Schema::hasTable('inboxes'));
        $this->assertTrue(Schema::hasTable('messages'));
    }

    public function test_a_domain_s_pages_send_a_guest_to_sign_in(): void
    {
        $this->withExceptionHandling();

        $this->get('/tasks')->assertRedirect('/login');
    }
}
