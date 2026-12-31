<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Records\RecordReference;
use Domain\Artifacts\Http\Support\ArtifactShareSection;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The public link of an artifact as its share dialog gets it, where something gives a public address.
 */
#[TestSubject(ArtifactShareSection::class)]
final class ArtifactShareSectionTest extends EngineTestCase
{
    use SharesByLink;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');
    }

    public function test_it_says_what_goes_out_and_how_far_its_screens_are(): void
    {
        $person = $this->actor();
        [, $id] = $this->publishedScreen();
        $this->signIn($person);
        $this->lease();

        $section = $this->app->make(ArtifactShareSection::class)->sectionFor(new RecordReference('artifact', $id))->get();
        $content = $section->content->toArray();

        $this->assertSame(1, $content['total']);
        $this->assertContains('screens/home.html', $content['fileNames']);
        $this->assertCount(1, $content['screenNames']);
        $this->assertSame(1, $content['drawn']);
        $this->assertStringContainsString('1 screen,', $content['goesOut']);
        $this->assertFalse($section->isUnderWay);

        $this->assertNotEmpty($content['followed']);
    }
}
