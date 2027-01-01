<?php

declare(strict_types=1);

namespace Tests\Engine\Storage;

use App\Engine\Storage\Commands\AnnounceStorageChange\AnnounceStorageChangeCommand;
use App\Engine\Storage\Events\StorageChanged;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnnounceStorageChangeCommand::class)]
final class AnnounceStorageChangeCommandTest extends EngineTestCase
{
    public function test_it_raises_the_change(): void
    {
        Event::fake([StorageChanged::class]);

        $this->dispatch(new AnnounceStorageChangeCommand());

        Event::assertDispatched(StorageChanged::class);
    }
}
