<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\WaitingRepositorySource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsWaitingRecords;

#[TestSubject(WaitingRepositorySource::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class WaitingRepositorySourceTest extends EngineTestCase
{
    use ReadsWaitingRecords;
    use SeedsChatAccounts;

    public function test_a_repository_waits_for_the_user_of_the_account_and_for_nobody_else_in_the_chat(): void
    {
        $this->seedAda();

        $chatId = $this->chatOf($this->bob, $this->ada);
        $asked = RequestedRepositoryData::waiting(RepositoryAddress::on('github.com', 'acme/shop')->get(), true);
        $command = new CreateRepositoryRequestCommand($this->account->id, $chatId, $asked);

        $this->asActor($this->agent, fn () => $this->dispatch($command));

        [$waiting] = $this->waitingFor($this->ada, RepositoryRequest::class);

        $this->assertSame($chatId, $waiting->place->get()->id);
        $this->assertSame($this->agent->actorId(), $waiting->askerActorId->get());
        $this->assertSame([], $this->waitingFor($this->bob, RepositoryRequest::class));
    }
}
