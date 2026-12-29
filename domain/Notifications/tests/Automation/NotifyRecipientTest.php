<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Dto\Execution;
use Domain\Notifications\Automation\AutomatedNoticeData;
use Domain\Notifications\Automation\NotifyRecipient;
use Domain\Notifications\Models\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(NotifyRecipient::class)]
#[CoversClass(AutomatedNoticeData::class)]
#[TestSubject(NotifyRecipient::class)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class NotifyRecipientTest extends EngineTestCase
{
    public function test_words_that_ask_to_be_notified_give_its_text(): void
    {
        $action = $this->app->make(NotifyRecipient::class);

        $this->assertSame(['text' => 'The build is ready'], $action->inputFrom('notify me: the build is ready')->get());
        $this->assertSame([], $action->inputFrom('Notify me')->get());
        $this->assertTrue($action->inputFrom('notify them')->isEmpty());
    }

    #[DataProvider('texts')]
    public function test_the_recipient_gets_one_notification_which_is_the_receipt(string $text): void
    {
        $maker = $this->actor();
        $recipient = $this->newActor();
        $choice = NotifyRecipient::saying($text);
        $execution = new Execution(
            runId: 'run-1',
            title: 'Release watch',
            makerId: $maker->actorId(),
            automationId: 'automation-1',
            home: new RecordReference('inbox', 'chat-1'),
            action: ActionData::chosenFor($recipient->actorId(), $choice),
        );

        $outcome = $this->app->make(NotifyRecipient::class)->perform($execution);
        $notification = Notification::query()->sole();

        $this->assertSame('Release watch', $notification->title);
        $this->assertSame($text, $notification->text);
        $this->assertSame($recipient->actorId(), $notification->recipient);
        $this->assertSame(RecordReference::of($notification)->toText(), $outcome->receipt);
    }

    /**
     * What it may say beside the name of the automation.
     *
     * @return array<string, array{string}>
     */
    public static function texts(): array
    {
        return [
            'a text' => ['The release is due.'],
            'nothing more' => [''],
        ];
    }

    public function test_a_text_that_is_too_long_is_refused(): void
    {
        $action = $this->app->make(NotifyRecipient::class);

        $this->assertThrows(
            static fn () => $action->assertTakes(['text' => str_repeat('a', 2001)]),
            ValidationException::class,
        );
    }
}
