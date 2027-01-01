<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactVisitor;
use Domain\Artifacts\Support\VisitorCache;
use Domain\Artifacts\Support\VisitorOriginReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(VisitorOriginReader::class)]
final class VisitorOriginReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SharesByLink;

    public function test_a_journal_without_visitors_looks_once_and_a_new_visitor_is_found_at_once(): void
    {
        Storage::fake('artifacts');

        $owner = $this->actor();
        [$agent, $artifactId] = $this->publishedScreen();
        $inboxId = $this->openInbox('Checkout', $owner, $agent)->id;
        $origins = $this->app->make(ActorOriginReader::class);

        $this->app->make(VisitorCache::class)->forget();

        $asked = $this->queriesOn('artifact_visitors', function () use ($origins, $owner): void {
            $this->assertSame([], $origins->originsOf([$owner->actorId()]));
            $this->assertSame([], $origins->originsOf([$owner->actorId()]));
            $this->assertSame([], $origins->actorIdsFromElsewhere());
        });

        $this->assertCount(1, $asked);

        $artifact = Artifact::query()->findOrFail($artifactId)->asResource();
        $visitor = ArtifactVisitor::create($artifact, $inboxId, 'Noa');

        $found = $origins->originsOf([$owner->actorId(), $visitor->actorId()]);

        $this->assertSame([$visitor->actorId()], array_keys($found));
        $this->assertSame([$visitor->actorId()], $origins->actorIdsFromElsewhere());
    }

    public function test_a_journal_without_visitors_has_no_cache_miss_after_the_first_read(): void
    {
        Cache::memo()->forget('artifact-visitors:changes');
        $visitors = $this->app->make(VisitorCache::class);
        $this->assertFalse($visitors->hasVisitors());

        $this->app->forgetScopedInstances();
        $misses = [];
        Event::listen(CacheMissed::class, static function (CacheMissed $event) use (&$misses): void {
            $misses[] = $event->key;
        });

        $this->assertFalse($visitors->hasVisitors());
        $this->assertSame([], $misses);
    }
}
