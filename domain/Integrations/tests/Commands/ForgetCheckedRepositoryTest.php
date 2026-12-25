<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\ForgetCheckedRepository\ForgetCheckedRepositoryCommand;
use Domain\Integrations\Commands\KeepCheckedRepository\KeepCheckedRepositoryCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\CheckedRepository;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ForgetCheckedRepositoryCommand::class)]
final class ForgetCheckedRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_only_the_repository_that_is_named_is_forgotten(): void
    {
        $chatId = $this->chatOf($this->ada);
        $shop = RepositoryAddress::on('github.com', 'acme/shop')->get();
        $tools = RepositoryAddress::on('github.com', 'acme/tools')->get();

        $this->dispatch(new KeepCheckedRepositoryCommand($this->account->id, $chatId, $shop));
        $this->dispatch(new KeepCheckedRepositoryCommand($this->account->id, $chatId, $tools));
        $this->dispatch(new ForgetCheckedRepositoryCommand($this->account->id, $chatId, $shop));

        $this->assertSame('acme/tools', CheckedRepository::query()->sole()->repository);
    }
}
