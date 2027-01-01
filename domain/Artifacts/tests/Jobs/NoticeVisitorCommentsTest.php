<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Jobs;

use Domain\Artifacts\Events\ArtifactVisitorsCommented;
use Domain\Artifacts\Jobs\NoticeVisitorComments;
use Domain\Artifacts\Tests\Support\SeedsVisitorComments;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(NoticeVisitorComments::class)]
final class NoticeVisitorCommentsTest extends EngineTestCase
{
    use SeedsVisitorComments;

    public function test_it_says_once_that_visitors_commented(): void
    {
        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        [, $artifactId] = $this->publishedScreen();

        $this->signIn($this->actor());
        $this->openForComments($artifactId);
        $this->sendAsVisitor($artifactId);
        $this->sendAsVisitor($artifactId, 'Lee');

        $round = function (): void {
            $this->app->call([new NoticeVisitorComments(), 'handle']);
        };

        $this->journal->dispatched([$round, $round], function (AssertableJournal $journal): void {
            $journal->assertRaised(ArtifactVisitorsCommented::class, times: 1);
        });
    }
}
