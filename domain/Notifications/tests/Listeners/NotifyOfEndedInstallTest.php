<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use App\Engine\Extensions\Events\ExtensionInstallEnded;
use Domain\Notifications\Listeners\NotifyOfEndedInstall;
use Domain\Notifications\Models\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotifyOfEndedInstall::class)]
final class NotifyOfEndedInstallTest extends EngineTestCase
{
    #[TestWith([false, 'failed_title'])]
    #[TestWith([true, 'installed_title'])]
    public function test_the_one_who_said_yes_is_notified(bool $isInstalled, string $title): void
    {
        $user = $this->actor();

        event(new ExtensionInstallEnded('extension', 'version', 'Ticket Board', $isInstalled, $user->actorId()));

        $expected = __("notifications.extension.{$title}", ['name' => 'Ticket Board']);

        $this->assertStringContainsString('Ticket Board', $expected);
        $this->assertSame($expected, Notification::query()->sole()->title);
    }
}
