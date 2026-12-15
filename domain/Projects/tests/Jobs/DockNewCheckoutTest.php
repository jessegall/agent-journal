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
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Jobs\DockNewCheckout;
use Domain\Projects\Tests\Support\SeedsStorage;
use PhpOption\None;
use PhpOption\Some;

#[Tests(DockNewCheckout::class)]
final class DockNewCheckoutTest extends EngineTestCase
{
    use SeedsDockItems;
    use SeedsStorage;

    public function test_an_agent_s_new_folder_is_docked_only_in_the_chat_it_works_in(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->workingChat();
        $secondChatId = $this->secondChat();

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy(), None::create()));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }

    public function test_a_folder_made_for_a_chat_is_docked_only_in_that_chat(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->dockChat();
        $secondChatId = $this->secondChat();

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy(), new Some($chatId)));

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }

    public function test_a_folder_made_outside_a_chat_is_docked_nowhere(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->dockChat();

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy(), None::create()));

        $this->assertDatabaseCount('project_checkouts', 1);
        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    public function test_without_chat_the_folder_is_made_and_docked_nowhere(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $chatId = $this->workingChat();

        $this->switchOff(ChatDomain::class);

        $this->dispatch(new CreateProjectCheckoutCommand($project->id, self::separateCopy(), None::create()));

        $this->assertDatabaseCount('project_checkouts', 1);
        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * A second chat of the signed-in actor, by its id.
     */
    private function secondChat(): string
    {
        $data = CreateInboxData::from(['label' => 'Other']);

        return $this->domain(InboxesApi::class)->create($data, [$this->current()->actor()])->id;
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
