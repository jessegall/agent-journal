<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\TestExtension\Commands\RemoveNotesProfile\RemoveNotesProfileCommand;
use Domain\TestExtension\Data\NotesProfileData;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension changes a profile through the door of the profiles.
 */
#[TestSubject(RemoveNotesProfileCommand::class)]
final class RemoveNotesProfileTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_step_changes_the_profile(): void
    {
        $this->actor();
        $profile = $this->profile(['name' => 'Notes']);
        $data = NotesProfileData::new($profile->id);

        $this->dispatch(new RemoveNotesProfileCommand($data));

        $this->assertFalse(Profile::query()->offered()->whereKey($profile->id)->exists());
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
