<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Integrations\Commands\NoteKeyEnd\NoteKeyEndCommand;
use Domain\Integrations\Tests\Support\PlaysGitlab;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(NotificationsDomain::class)]
#[TestSubject(NoteKeyEndCommand::class)]
final class NoteKeyEndTest extends EngineTestCase
{
    use PlaysGitlab;
    use SeedsIntegrations;

    public function test_a_user_gets_one_notification_for_each_end_of_a_key(): void
    {
        $this->fakeSecrets();
        $this->playGitlab(endsOn: new Some('2027-03-12'));

        $user = $this->actor();
        $account = $this->gitlabAccount($user);

        $this->dispatch(new NoteKeyEndCommand($account->id));
        $this->dispatch(new NoteKeyEndCommand($account->id));

        $this->assertSame(1, Notification::query()->count());

        $this->playGitlab(endsOn: new Some('2028-03-12'));
        $this->gitlabAccount($user);
        $this->dispatch(new NoteKeyEndCommand($account->id));

        $this->assertSame(2, Notification::query()->count());
    }

    public function test_a_key_without_an_end_gives_no_notification(): void
    {
        $this->fakeSecrets();
        $this->playGitlab(endsOn: new None());

        $this->dispatch(new NoteKeyEndCommand($this->gitlabAccount($this->actor())->id));

        $this->assertSame(0, Notification::query()->count());
    }
}
