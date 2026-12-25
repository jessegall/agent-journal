<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Events\RecordShared;
use App\Engine\Records\Events\RecordTransferred;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Agents\Listeners\NoticeSharedRecord;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(NoticeSharedRecord::class)]
final class NoticeSharedRecordTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_an_agent_hears_once_who_shared_what_with_it(): void
    {
        $sharer = $this->agentActor();
        $receiver = $this->agentActor();
        $data = CreateDocumentData::new(title: 'Stock list', body: 'Counted.');
        $document = $this->asActor($sharer, fn () => $this->dispatch(new CreateDocumentCommand($data)));
        $held = $this->heldFor("document:{$document->id}", $sharer->actorId(), Audience::ofActor($receiver->actorId()));

        $this->assertCount(1, $held);
        $this->assertSame($receiver->actorId(), $held[0]->actorId());
        $this->assertStringContainsString('Stock list', $held[0]->text());
    }

    public function test_an_agent_hears_of_a_record_that_is_its_own_from_now_on(): void
    {
        $receiver = $this->agentActor()->actorId();
        $given = new RecordTransferred('transfer', 'note:01JAAAAAAAAAAAAAAAAAAAAAAA', 'agent', $receiver);

        $held = $this->heldAfter($given);

        $this->assertCount(1, $held);
        $this->assertStringContainsString('yours', $held[0]->text());
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_nobody_is_told_of_a_record_shared_with_a_project_or_with_a_user(bool $isProject): void
    {
        $user = $this->actor()->actorId();

        if ($isProject) {
            $audience = Audience::ofProject('01JPROJECTAAAAAAAAAAAAAAAA');
        } else {
            $audience = Audience::ofActor($user);
        }

        $this->assertSame([], $this->heldFor('document:01JAAAAAAAAAAAAAAAAAAAAAAA', 'agent', $audience));
    }

    /**
     * The notices the listener holds for the share.
     *
     * @param  string  $record
     * @param  string  $sharerId
     * @param  Audience  $audience
     * @return list<RecordNotice>
     */
    private function heldFor(string $record, string $sharerId, Audience $audience): array
    {
        return $this->heldAfter(new RecordShared('share', $record, $sharerId, $audience));
    }

    /**
     * The notices the listener holds once it hears of the event.
     *
     * @param  RecordShared|RecordTransferred  $event
     * @return list<RecordNotice>
     */
    private function heldAfter(RecordShared|RecordTransferred $event): array
    {
        $held = [];
        $real = $this->app->make(AgentsApi::class);
        $agents = $this->createStub(AgentsApi::class);

        $agents->method('exists')->willReturnCallback($real->exists(...));

        $agents->method('holdNotice')->willReturnCallback(static function (RecordNotice $notice) use (&$held): void {
            $held[] = $notice;
        });

        $this->app->instance(AgentsApi::class, $agents);

        $this->app->make(NoticeSharedRecord::class)->handle($event);

        return $held;
    }
}
