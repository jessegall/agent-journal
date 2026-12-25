<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateRepositoryRequestCommand::class)]
final class CreateRepositoryRequestTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_a_repository_is_asked_for_once_and_another_one_joins_what_waits(): void
    {
        $chatId = $this->chatOf($this->ada);

        foreach (['acme/shop', 'acme/tools', 'acme/shop'] as $name) {
            $repository = RequestedRepositoryData::waiting(RepositoryAddress::on('github.com', $name)->get(), true);

            $this->dispatch(new CreateRepositoryRequestCommand($this->account->id, $chatId, $repository));
        }

        $this->assertCount(2, RepositoryRequest::query()->sole()->waitingRepositories());
    }
}
