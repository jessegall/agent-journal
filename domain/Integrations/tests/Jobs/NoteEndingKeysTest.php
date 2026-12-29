<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Integrations\Jobs\NoteEndingKeys;
use Domain\Integrations\Tests\Support\PlaysGitlab;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsDomain;
use Illuminate\Support\Carbon;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(NotificationsDomain::class)]
#[TestSubject(NoteEndingKeys::class)]
final class NoteEndingKeysTest extends EngineTestCase
{
    use PlaysGitlab;
    use SeedsIntegrations;

    public function test_a_user_is_notified_a_week_before_the_end_and_not_again(): void
    {
        $this->fakeSecrets();
        $this->playGitlab(endsOn: new Some('2027-03-12'));
        $this->gitlabAccount($this->actor());

        $this->runJobOn('2027-03-04');

        $this->assertSame(0, Notification::query()->count());

        $this->runJobOn('2027-03-05');
        $this->runJobOn('2027-03-06');

        $this->assertSame(1, Notification::query()->count());
    }

    public function test_a_key_that_ended_before_anyone_was_told_is_not_said_to_end_soon(): void
    {
        $this->fakeSecrets();
        $this->playGitlab(endsOn: new Some('2027-03-12'));

        $account = $this->gitlabAccount($this->actor());

        $this->runJobOn('2027-03-20');

        $expected = __('integrations.key_end.title_ended', ['account' => $account->title()]);

        $this->assertSame($expected, Notification::query()->sole()->title);
    }

    /**
     * Runs the job as the clock does on the day, while nobody acts.
     */
    private function runJobOn(string $day): void
    {
        $this->travelTo(Carbon::parse($day)->setTime(9, 0));

        $this->app->call([new NoteEndingKeys(), 'handle']);
    }
}
