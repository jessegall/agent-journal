<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Drafts;

use App\Deprecated\Http\Drafts\Data\DraftQuestionsInput;
use App\Deprecated\Http\Drafts\DraftQuestionsRead;
use App\Deprecated\Http\Navigation\Support\DraftBuilderRegistry;
use App\Messages\Data\DraftQuestionsData;
use App\Deprecated\Support\Exceptions\DraftBuilderMissing;
use Tests\Fixtures\ClientDeclarations\StubDraftBuilder;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The questions of the draft producer of a noun; a noun with none is unavailable.
 */
#[TestsMachinery(DraftQuestionsRead::class)]
final class DraftQuestionsReadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_builders_questions_are_its_reply(): void
    {
        $this->app->make(DraftBuilderRegistry::class)->register('note', StubDraftBuilder::class);

        $reply = $this->read('note');

        $expected = [StubDraftBuilder::prompt(1), StubDraftBuilder::prompt(2), StubDraftBuilder::prompt(3)];
        $actual = array_column($reply->toArray()['questions'], 'prompt');
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_a_noun_with_no_builder_is_unavailable(): void
    {
        $this->expectException(DraftBuilderMissing::class);

        $this->read('nothing');
    }

    private function read(string $noun): DraftQuestionsData
    {
        return $this->app->make(DraftQuestionsRead::class)->of(DraftQuestionsInput::validateAndCreate(['noun' => $noun]));
    }
}
