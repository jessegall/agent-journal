<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * Each profile named gets one draft, a profile named twice included, and naming them again makes no second draft.
 */
#[TestsCommand(OpenProfileDraftsCommand::class)]
final class OpenProfileDraftsTest extends TestCase
{
    use RefreshHookDatabase;

    private const array PROFILES = ['agent', 'journal-worker'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles();
    }

    public function test_each_profile_gets_one_draft_however_often_it_is_named(): void
    {
        $this->journal->asSystem(new OpenProfileDraftsCommand([...self::PROFILES, 'agent']));
        $this->journal->asSystem(new OpenProfileDraftsCommand(self::PROFILES));

        $this->assertSame(self::PROFILES, $this->draftedProfiles());
    }

    /**
     * The named profiles' drafts, one key per draft, so a second draft would show twice.
     *
     * @return list<string>
     */
    private function draftedProfiles(): array
    {
        $keys = ProfileDraft::query()->orderBy('profile_key')->pluck('profile_key')->map(strval(...))->all();
        $named = array_intersect($keys, self::PROFILES);

        return array_values($named);
    }
}
