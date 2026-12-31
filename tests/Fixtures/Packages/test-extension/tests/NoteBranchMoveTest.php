<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\TestExtension\Listeners\NoteBranchMove;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\Support\ProjectWork;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension moves a branch of a project and listens for what came of it.
 */
#[TestSubject(NoteBranchMove::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class NoteBranchMoveTest extends EngineTestCase
{
    use SeedsStorage;

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_a_released_branch_leaves_a_note_of_what_came_of_it(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $this->agentsDocker()->output = "move loose\n";

        $this->app->make(ProjectWork::class)->release($project->id, 'main', self::COMMIT, self::COMMIT);

        $line = __('test_extension.note_of_branch_move', ['branch' => 'main', 'outcome' => 'loose']);

        $this->assertSame([$line], Note::query()->pluck('title')->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
