<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\SearchForInteractions\SearchForInteractionsCommand;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchForInteractionsCommand::class)]
final class SearchForInteractionsTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    #[WritesRecords('A version of before this column says nothing yet, which no command leaves behind.')]
    public function test_a_version_of_before_keeps_what_the_search_finds(): void
    {
        [, $id] = $this->playableDesign();
        $version = Artifact::query()->findOrFail($id)->versionNumbered(1)->get();

        DB::table('artifact_versions')->update(['is_interactive' => null]);

        $this->dispatch(new SearchForInteractionsCommand($version->id));

        $this->assertTrue($version->refresh()->isInteractive());
    }

    public function test_a_version_that_is_gone_is_passed_over(): void
    {
        $this->expectNotToPerformAssertions();

        $this->dispatch(new SearchForInteractionsCommand('01arz3ndektsv4rrffq69g5fav'));
    }
}
