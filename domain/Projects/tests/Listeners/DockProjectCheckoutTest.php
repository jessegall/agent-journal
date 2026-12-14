<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Listeners\DockProjectCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(DockProjectCheckout::class)]
final class DockProjectCheckoutTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsStorage;

    public function test_an_agent_s_new_folder_is_docked_in_its_chat(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->dockChat();
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::SeparateCopy]);

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }
}
