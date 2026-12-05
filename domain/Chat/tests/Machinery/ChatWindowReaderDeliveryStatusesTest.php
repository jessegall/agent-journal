<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Inboxes\Models\Inbox;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Support\MarkdownText;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\MessageEntryData;
use Domain\Chat\Enums\DeliveryStatus;
use Domain\Chat\Repositories\Support\ChatWindowReader;
use Domain\Chat\Support\ChatAgents;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * Each of the user's messages shows how far it got: sent, arrived in the agent's session, read by the agent, or not
 * delivered with its reason; it only moves forward.
 */
#[TestsMachinery(ChatWindowReader::class)]
final class ChatWindowReaderDeliveryStatusesTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_a_message_walks_from_sent_to_arrived_to_read_and_never_back(): void
    {
        [$chat, $message] = $this->sent();

        $this->assertSame(DeliveryStatus::Sent, $this->shown($chat)->delivery);

        $message->markDelivered(CarbonImmutable::now());
        $this->assertSame(DeliveryStatus::Arrived, $this->shown($chat)->delivery);

        $message->failDelivery('Too late.', CarbonImmutable::now());
        $this->assertSame(DeliveryStatus::Arrived, $this->shown($chat)->delivery);

        MessageReadEntry::create($message, $this->journal->agentCalled('Planner'), CarbonImmutable::now());
        $this->assertSame(DeliveryStatus::Read, $this->shown($chat)->delivery);
    }

    public function test_a_failed_delivery_shows_its_reason(): void
    {
        $deliveryFailure = 'The start was refused.';
        [$chat, $message] = $this->sent();

        $message->failDelivery($deliveryFailure, CarbonImmutable::now());

        $shown = $this->shown($chat);

        $this->assertSame([
            DeliveryStatus::Failed,
            $deliveryFailure,
        ], [
            $shown->delivery,
            $shown->deliveryFailure,
        ]);
    }

    public function test_a_message_carries_its_markdown_as_safe_html(): void
    {
        [$chat] = $this->sent('Run `ls` <b>now</b>');

        $html = $this->shown($chat)->bodyHtml;

        $this->assertSame([true, false], [str_contains($html, '<code>ls</code>'), str_contains($html, '<b>')]);
    }

    public function test_a_message_keeps_each_line_its_writer_made(): void
    {
        $text = "ok\nThe sea is vast.";
        [$chat] = $this->sent($text);

        $this->assertSame(MarkdownText::messageHtmlOf($text), $this->shown($chat)->bodyHtml);
        $this->assertNotSame(MarkdownText::safeHtmlOf($text), $this->shown($chat)->bodyHtml);
    }

    /**
     * @return array{Inbox, Message}
     */
    private function sent(string $text = 'Run the checks.'): array
    {
        $this->journal->owner()->idleAgent('Planner');

        $chat = $this->journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Planner')
            ->pairChatOf('Owner', 'Planner');

        $id = $this->journal->runAs('Owner', new SendMessageCommand($chat->id, $text));
        $this->journal->actAs('Owner');

        return [
            $chat,
            Message::query()->findOrFail($id),
        ];
    }

    private function shown(Inbox $chat): MessageEntryData
    {
        $planner = $this->journal->agentCalled('Planner')->id;
        $agent = $this->app->make(ChatAgents::class)->visibleAgent($planner);
        $entries = $this->app->make(ChatWindowReader::class)->pageFor($agent, $chat, null)->entries;

        return $entries[array_key_last($entries)]->message;
    }
}
