<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Listeners;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Listeners\ListProjectOfChat;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\ChatRepository;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectGivenToChat;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ListProjectOfChat::class)]
final class ListProjectOfChatTest extends EngineTestCase
{
    public function test_a_project_puts_its_repository_on_the_list_and_one_without_is_remembered(): void
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Work', members: [$user])->id;
        $give = function (string $name, Option $repository) use ($user, $chatId): string {
            $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: $name)));

            $this->app->make(ListProjectOfChat::class)->handle(
                new ProjectGivenToChat($project->id, $project->number, $chatId, $user->actorId(), $repository),
            );

            return $project->id;
        };

        $site = $give('Site', new Some('https://github.com/Acme/Site.git'));
        $draft = $give('Draft', new None());

        $listed = ChatRepository::query()->forChat($chatId)->sole();

        $this->assertSame(['github.com', 'acme', 'site'], [$listed->host, $listed->owner, $listed->name->get()]);
        $this->assertSame($site, $listed->project_id->get());
        $this->assertSame($user->actorId(), $listed->actor_id);
        $this->assertTrue(ChatProject::query()->forChat($chatId)->forProject($draft)->exists());
    }
}
