<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\KeepCheckedRepository\KeepCheckedRepositoryCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\CheckedRepository;
use Domain\Integrations\Tests\Support\SeedsChatAccounts;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(KeepCheckedRepositoryCommand::class)]
final class KeepCheckedRepositoryTest extends EngineTestCase
{
    use SeedsChatAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAda();
    }

    public function test_a_day_later_it_is_the_first_time_again(): void
    {
        $repository = RepositoryAddress::on('github.com', 'acme/shop')->get();
        $keep = new KeepCheckedRepositoryCommand($this->account->id, $this->chatOf($this->ada), $repository);

        $this->dispatch($keep);
        $this->travel(23)->hours();
        $this->assertFalse($this->dispatch($keep));

        $this->travel(2)->hours();
        $this->assertTrue($this->dispatch($keep));
        $this->assertFalse($this->dispatch($keep));
    }

    public function test_only_the_first_time_in_a_chat_is_the_first(): void
    {
        $repository = RepositoryAddress::on('github.com', 'acme/shop')->get();
        $chatId = $this->chatOf($this->ada);
        $keep = new KeepCheckedRepositoryCommand($this->account->id, $chatId, $repository);

        $this->assertTrue($this->dispatch($keep));
        $this->assertFalse($this->dispatch($keep));

        $inSecondChat = new KeepCheckedRepositoryCommand($this->account->id, $this->chatOf($this->ada), $repository);

        $this->assertTrue($this->dispatch($inSecondChat));
        $this->assertSame(2, CheckedRepository::query()->count());
    }
}
