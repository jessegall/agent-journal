<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Comments;

use App\Records\Contracts\RecordRegistry;
use App\Support\RecordReference;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Dtos\Support\CommentPosition;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner reads where a comment stands.
 */
#[TestsRoute('GET', 'comments.location')]
final class CommentLocationControllerLocationGetTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(CommentsDomain::class, DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        $reference = "doc {$document->number}";
        $target = $journal->service(RecordRegistry::class)->identify(RecordReference::parse($reference));
        $commentId = $journal->run(
            new PostCommentCommand(
                $target,
                CommentPosition::wholeRecord(),
                'Is this still open?',
                (string) Str::uuid(),
            ),
        )->get()->id;

        return RouteCall::as(Caller::User)->query(['target' => $reference, 'comment' => $commentId]);
    }
}
