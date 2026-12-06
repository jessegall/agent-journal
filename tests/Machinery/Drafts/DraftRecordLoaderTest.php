<?php

declare(strict_types=1);

namespace Tests\Machinery\Drafts;

use App\Http\Drafts\Data\DraftRepliesInput;
use App\Http\Loaders\Drafts\DraftRecordLoader;
use App\Http\Navigation\Support\DraftBuilderRegistry;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\ClientDeclarations\StubDraftBuilder;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The producer of a noun drafts a record from the caller's three answers, each up to 2000 characters of any script;
 * a fourth answer or a longer one is refused before it runs.
 */
#[TestsMachinery(DraftRecordLoader::class)]
final class DraftRecordLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(DraftBuilderRegistry::class)->register('note', StubDraftBuilder::class);
    }

    public function test_three_accented_replies_of_2000_characters_draft_a_record(): void
    {
        $reply = str_repeat('é', 2000);

        $drafted = $this->app->make(DraftRecordLoader::class)(
            DraftRepliesInput::validateAndCreate(['noun' => 'note', 'replies' => [$reply, $reply, $reply]]),
        );

        $this->assertSame(['title' => $reply], $drafted->fields);
        $this->assertSame(StubDraftBuilder::AGENT, $drafted->agent);
    }

    public function test_a_fourth_reply_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        DraftRepliesInput::validateAndCreate(['noun' => 'note', 'replies' => ['a', 'b', 'c', 'd']]);
    }

    public function test_an_reply_of_2001_characters_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        DraftRepliesInput::validateAndCreate(['noun' => 'note', 'replies' => ['a', 'b', str_repeat('é', 2001)]]);
    }
}
