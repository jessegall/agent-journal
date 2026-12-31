<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use App\Engine\Options\Some;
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
        $user = $this->actor();

        event(new AgentNewsLeftUntaken(
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            '01JBBBBBBBBBBBBBBBBBBBBBBB',
            1,
            'Saar',
            3,
            CarbonImmutable::now(),
            $isTold,
            new Some($user->actorId()),
        ));

        $this->assertSame($count, Notification::query()->count());
    }
}
