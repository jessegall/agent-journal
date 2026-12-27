<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Policies;

use Domain\Tags\Policies\TagPolicy;
use Domain\Tags\Tests\Support\SeedsTags;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a user can do with a tag that only stands on records others hide.
 */
#[TestSubject(TagPolicy::class)]
final class TagPolicyTest extends EngineTestCase
{
    use SeedsTags;

    #[TestWith(['RenameTagCommand'])]
    #[TestWith(['JoinTagsCommand'])]
    #[TestWith(['DeleteTagCommand'])]
    public function test_a_user_changes_no_tag_they_do_not_find(string $action): void
    {
        $this->actor();

        $shown = $this->tag('goods', $this->bookmarkReference());

        $otherBookmark = $this->bookmarkReference();
        $tag = $this->tag('stock', $otherBookmark);

        $this->hideBookmark($otherBookmark);

        $data = ['name' => 'mine', 'into' => $shown->id];

        $this->withExceptionHandling()->post("/actions/{$action}/{$tag->id}", $data)->assertClientError();

        $this->assertDatabaseHas('tags', ['id' => $tag->id, 'name' => 'stock']);
        $this->assertDatabaseHas('tagged_records', ['tag_id' => $tag->id]);
    }
}
