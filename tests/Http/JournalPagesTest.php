<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\AppContext\JournalPages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalPages::class)]
final class JournalPagesTest extends EngineTestCase
{
    public function test_an_owner_gets_the_settings_and_the_users(): void
    {
        $this->actingOwner();

        $this->assertSame(['settings', 'users.index'], $this->routesOfPages());
    }

    public function test_another_user_gets_only_the_settings(): void
    {
        $this->actor();

        $this->assertSame(['settings'], $this->routesOfPages());
    }

    /**
     * The names of the routes the pages stand at.
     *
     * @return list<string>
     */
    private function routesOfPages(): array
    {
        return array_column($this->app->make(JournalPages::class)->all(), 'routeName');
    }
}
