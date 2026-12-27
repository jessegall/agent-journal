<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Updates\Console\UpdateChangeNotifier;
use App\Engine\Updates\Events\UpdateChanged;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateChangeNotifier::class)]
final class UpdateChangeNotifierTest extends EngineTestCase
{
    public function test_the_host_updater_notifies_every_open_page_that_its_update_changed(): void
    {
        $this->recordEvents();

        $this->artisan('journal:update-reported')->assertSuccessful();

        $this->assertRaised(UpdateChanged::class);
    }
}
