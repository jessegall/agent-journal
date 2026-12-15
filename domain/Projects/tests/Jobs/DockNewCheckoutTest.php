<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Jobs\DockNewCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(DockNewCheckout::class)]
final class DockNewCheckoutTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsStorage;

    public function test_an_agent_s_new_folder_is_docked_in_its_chat(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->dockChat();

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy()));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
    }

    public function test_without_chat_the_folder_is_made_and_docked_nowhere(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->dockChat();

        $this->switchOff(ChatDomain::class);

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy()));

        $this->assertDatabaseCount('project_checkouts', 1);
        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * A checkout in a separate copy.
     */
    private static function separateCopy(): CreateProjectCheckoutData
    {
        return CreateProjectCheckoutData::from(['mode' => FolderMode::SeparateCopy]);
    }

    /**
     * Runs the journal from here on without the domain.
     *
     * @param  class-string  $domain
     */
    private function switchOff(string $domain): void
    {
        $domains = array_diff(config('journal.domains'), [$domain]);

        config(['journal.domains' => array_values($domains)]);

        $this->app->forgetInstance(DomainRegistry::class);
        $this->app->forgetInstance(CommandBus::class);
    }
}
