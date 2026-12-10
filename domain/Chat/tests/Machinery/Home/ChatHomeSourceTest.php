<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery\Home;

use App\Deprecated\Http\Pages\Home\Data\HomeNeedData;
use App\Deprecated\Processes\Enums\Tone;
use Domain\Chat\Http\Support\ChatHomeSource;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Domain\Questions\Tests\Fixtures\QuestionFixtureBuilder;
use Spatie\LaravelData\Optional;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

/**
 * Home lists each question an agent waits on as an item that needs the owner, opening the chat it was asked in.
 */
#[TestsMachinery(ChatHomeSource::class)]
final class ChatHomeSourceTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [];

    public function test_an_unanswered_question_needs_the_owner_and_opens_its_chat(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Planner', 'agent');
        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner')
            ->pairChatOf('Owner', 'Planner');
        $this->journal->fixtures(QuestionFixtureBuilder::class)->question('Database', $inbox, 'Planner', 'Owner');
        $this->actingAs($this->journal->ownerUser());

        $needs = $this->app->make(ChatHomeSource::class)->needs();

        $chatAddress = route('chat.show', ['chat' => $inbox->id], false);
        $this->assertSame([[$chatAddress, Tone::Note]], array_map($this->addressAndTone(...), $needs));
    }

    public function test_with_no_question_and_no_message_nothing_needs_the_owner(): void
    {
        $this->journal->owner()->installProfiles();
        $this->actingAs($this->journal->ownerUser());
        $source = $this->app->make(ChatHomeSource::class);

        $this->assertSame([], $source->needs());
        $this->assertInstanceOf(Optional::class, $source->unread());
    }

    /**
     * @return array{string, Tone}
     */
    private function addressAndTone(HomeNeedData $need): array
    {
        return [$need->href, $need->tone];
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
