<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use App\Engine\Options\Some;
use App\Http\Data\ReaderFieldData;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Events\AgentNewsLeftUntaken;
use Domain\Notifications\Listeners\NotifyOfUntakenNews;
use Domain\Notifications\Models\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotifyOfUntakenNews::class)]
final class NotifyOfUntakenNewsTest extends EngineTestCase
{
    #[TestWith([true, 1])]
    #[TestWith([false, 0])]
    public function test_the_user_is_notified_only_when_it_is_to_be_told(bool $isTold, int $count): void
    {
        $this->leftUntaken($this->actor()->actorId(), CarbonImmutable::now(), $isTold);

        $this->assertSame($count, Notification::query()->count());
    }

    public function test_the_notification_gives_the_page_the_time_and_writes_none_in_its_words(): void
    {
        $this->freezeSecond();

        $since = CarbonImmutable::now()->subHour();

        $this->leftUntaken($this->actor()->actorId(), $since, true);

        $notification = Notification::query()->sole();
        $item = $notification->toListItem();
        $field = collect($notification->toRecordReader()->fields)->sole(
            static fn (ReaderFieldData $field): bool => $field->isTime,
        );

        $this->assertSame(trans_choice('notifications.untaken_news.text', 3), $item->line->get());
        $this->assertEquals($since, $item->lineSince->get());
        $this->assertSame($since->toAtomString(), $field->value);
    }

    /**
     * Raises that three pieces of news of an agent of the user wait since the moment.
     */
    private function leftUntaken(string $ownerId, CarbonImmutable $since, bool $isTold): void
    {
        event(new AgentNewsLeftUntaken(
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            '01JBBBBBBBBBBBBBBBBBBBBBBB',
            1,
            'Noor',
            3,
            $since,
            $isTold,
            new Some($ownerId),
        ));
    }
}
