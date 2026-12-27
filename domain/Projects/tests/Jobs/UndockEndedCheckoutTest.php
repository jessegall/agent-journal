<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Records\RecordReference;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\UndockEndedCheckout;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UndockEndedCheckout::class)]
final class UndockEndedCheckoutTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsInbox;
    use SeedsStorage;

    public function test_the_next_folder_of_an_agent_takes_the_place_of_the_one_that_ended(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->workingChat();

        $first = $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy()));
        $next = $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy()));

        $this->assertNotSame($first->id, $next->id);
        $this->assertSame(
            [RecordReference::to(ProjectCheckout::class, $next->id)->toText()],
            DockItem::query()->openIn($chatId)->pluck('record')->all(),
        );
    }

    /**
     * A checkout in a separate copy.
     */
    private static function separateCopy(): CreateProjectCheckoutData
    {
        return CreateProjectCheckoutData::fromFolderMode(FolderMode::SeparateCopy);
    }
}
