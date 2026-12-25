<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\RequestUpdateUse\RequestUpdateUseCommand;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Tests\Support\PlaysPrivateJournal;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RequestUpdateUseCommand::class)]
final class RequestUpdateUseTest extends EngineTestCase
{
    use PlaysPrivateJournal;

    public function test_the_question_comes_once_and_a_choice_stays(): void
    {
        $this->playJournalRepository();

        $owner = $this->makeOwner($this->actor());
        $account = $this->connectedAccount($owner);

        $this->dispatch(new RequestUpdateUseCommand($account->id));

        $this->assertSame(UpdateUse::Requested, $this->stored($account)->update_use);

        $this->chooseUpdateUse($owner, $account, UpdateUse::Refused);
        $this->dispatch(new RequestUpdateUseCommand($account->id));

        $this->assertSame(UpdateUse::Refused, $this->stored($account)->update_use);
    }
}
