<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Machinery;

use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Exceptions\SettingsDocumentInvalid;
use App\Deprecated\Settings\Setting\SettingRegistry;
use Domain\Profiles\Tests\TestCase;
use Domain\Scripts\Data\ScriptSource;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The journal makes a profile a test names, saves drafts and activates profiles through
 * their commands, and changes, reads and breaks a stored setting.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalProfilesTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The profile and settings commands commit for real, so these tables are emptied around each test.
     */
    protected const array TABLES = [
        'profile_draft_revisions', 'profile_drafts', 'profile_revisions', 'profiles', 'settings_records', 'shell_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_profile_a_test_names_is_made_the_first_time_it_is_named(): void
    {
        $writer = StartProfileKey::fromString('writer');
        $this->assertThrows(fn () => $this->journal->assertProfileActive($writer));

        $this->journal->idleAgent('Scribe', 'writer');

        $this->journal->assertProfileActive($writer);
        $this->assertTrue($writer->equals($this->journal->agentCalled('Scribe')->profile_key));
    }

    public function test_a_saved_draft_and_an_activated_profile_read_back_as_their_saved_revision(): void
    {
        $draft = StartProfileKey::fromString('draft-test');
        $reviewer = TestProposal::profile('journal-reviewer', 'Review the change.');

        $second = new ScriptSource('# Second');
        $this->journal->savedProfileDraft($draft, new ScriptSource('# First'))->savedProfileDraft($draft, $second);
        $this->journal->activatedProfile(TestProposal::of($reviewer))->assertProfileActive($reviewer->key);

        $this->assertSame(2, $this->journal->profileDraftOf($draft)->revision);
        $this->assertSame($second->text, $this->journal->profileDraftOf($draft)->currentRevision?->script_source->text);
        $this->assertSame($reviewer->key->key, $this->journal->profileCalled($reviewer->key)->key->key);
    }

    public function test_a_setting_changes_through_its_command_and_a_broken_record_fails_its_read(): void
    {
        $core = $this->app->make(SettingRegistry::class)->definition('Core');
        $this->assertInstanceOf(CoreSettingCatalogue::class, $core);

        $this->journal->setting('Core', $core->displayName, 'Our journal')
            ->setting('Core', $core->displayName, 'Our journal again')
            ->assertSetting($core->displayName, 'Our journal again');
        $this->assertSame(2, $this->journal->settingsRevision('Core'));

        $this->journal->malformedStoredSetting('Library', '{"settings":"not a list"}');
        $this->assertThrows(
            fn () => SettingsRecord::query()->ownedBy('Library')->sole()->document,
            SettingsDocumentInvalid::class,
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
