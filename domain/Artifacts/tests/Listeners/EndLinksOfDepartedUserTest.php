<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Listeners;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Models\User;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Listeners\EndLinksOfDepartedUser;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(EndLinksOfDepartedUser::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class EndLinksOfDepartedUserTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    private User $person;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->person);
    }

    public function test_deleting_a_user_ends_the_links_they_issued(): void
    {
        $second = $this->newActor();

        $this->signIn($second);
        $this->sharedLink($this->artifactId);

        $this->signIn($this->person);
        $this->makeOwner($this->person);
        $this->dispatch(new DeleteUserCommand($second->id));

        $this->assertSame(LinkEndReason::AccountGone, $this->linkOf($this->artifactId)->end_reason->get());
    }
}
