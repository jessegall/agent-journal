<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\ForgetRepositoryRefusal\ForgetRepositoryRefusalCommand;
use Domain\Integrations\Commands\KeepRepositoryRefusal\KeepRepositoryRefusalCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\RepositoryRefusal;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ForgetRepositoryRefusalCommand::class)]
final class ForgetRepositoryRefusalTest extends EngineTestCase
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

        $this->dispatch(new KeepRepositoryRefusalCommand($this->account->id, $chatId, $shop));
        $this->dispatch(new KeepRepositoryRefusalCommand($this->account->id, $chatId, $tools));
        $this->dispatch(new ForgetRepositoryRefusalCommand($this->account->id, $chatId, $shop));

        $this->assertSame('acme/tools', RepositoryRefusal::query()->sole()->repository);
    }
}
