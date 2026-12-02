<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Unit;

use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use PHPUnit\Framework\TestCase;
use Tests\Support\Assertions\AssertsDomainDeclarations;

/**
 * The Comments domain describes itself, requires only the domains that were approved and exports its listed types.
 */
final class CommentsDomainDeclarationTest extends TestCase
{
    use AssertsDomainDeclarations;

    public function test_it_describes_itself_requires_only_what_was_approved_and_exports_its_listed_types(): void
    {
        $this->assertDeclares(new CommentsDomain(), [ChatDomain::class], [
            'PostCommentCommand',
            'PostTextCommentCommand',
            'CommentPosted',
            'CommentResolver',
            'PublicCommentResolver',
            'CommentDetails',
            'CommentList',
            'RecordCommentLocation',
            'RecordCommentView',
            'TextCommentLocation',
            'TextCommentView',
            'WholeRecord',
            'PublicComment',
            'CommentPolicy',
            'CommentType',
            'ListCommentsPayload',
            'PublicCommentPage',
            'RecordReadsData',
            'RecordCommentsPartData',
        ]);
    }
}
