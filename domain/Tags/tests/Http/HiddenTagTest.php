<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Http;

use Domain\Tags\Commands\RenameTag\RenameTagCommand;
use Domain\Tags\Tests\Support\SeedsTags;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * What a user can do with a tag that only stands on records others hide.
 */
#[Tests(RenameTagCommand::class)]
final class HiddenTagTest extends EngineTestCase
{
    use SeedsTags;

    /**
     * @param  string  $action
     * @param  array<string, string>  $data
     */
    #[TestWith(['RenameTagCommand', ['name' => 'mine']])]
    #[TestWith(['JoinTagsCommand', ['into' => 'other']])]
    #[TestWith(['DeleteTagCommand', []])]
    public function test_a_user_changes_no_tag_they_do_not_find(string $action, array $data): void
    {
        $this->actor();

        $document = $this->document();
        $tag = $this->tag('stock', $document);

        $this->hide($document);

        $this->withExceptionHandling()->post("/actions/{$action}/{$tag->id}", $data);

        $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'stock']);
        $this->assertDatabaseHas('tagged_records', ['tag_id' => $tag->id]);
    }
}
