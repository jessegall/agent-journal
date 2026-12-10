<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Scripts\Commands\AdmitEditorMessage\AdmitEditorMessageCommand;
use Domain\Scripts\Commands\StopScriptEditorBinding\StopScriptEditorBindingCommand;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A message through an editor's inbox moves its idle deadline on from now, wakes a stopped binding and lets a save
 * through at the version the message carries.
 */
#[TestsCommand(AdmitEditorMessageCommand::class)]
final class AdmitEditorMessageTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    public function test_the_deadline_moves_on_and_a_stopped_binding_wakes(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $bindingId = $this->journal->openScriptEditor($profile);
        $agent = $this->journal->scriptEditorOf($profile);
        $this->journal->asSystem(new StopScriptEditorBindingCommand($agent->id, $bindingId));
        $before = $this->journal->scriptEditorBinding($agent, $bindingId)->generation;

        $this->journal->asSystem(new AdmitEditorMessageCommand($agent->id, $bindingId));

        $binding = $this->journal->scriptEditorBinding($agent, $bindingId);

        $this->assertNull($binding->stopped_at);
        $this->assertSame($before + 1, $binding->generation);
        $this->assertNull($binding->save_version);
    }

    public function test_a_save_the_message_carries_is_allowed(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $bindingId = $this->journal->openScriptEditor($profile);
        $agent = $this->journal->scriptEditorOf($profile);
        $messageId = strtolower((string) Str::ulid());

        $this->journal->asSystem(new AdmitEditorMessageCommand($agent->id, $bindingId, $messageId, 3));

        $binding = $this->journal->scriptEditorBinding($agent, $bindingId);

        $this->assertSame(3, $binding->save_version);
        $this->assertSame($messageId, $binding->save_message_id);
    }

    public function test_a_binding_the_editor_no_longer_holds_is_left_alone(): void
    {
        $this->journal->owner()->installProfiles()->account('Editor account')->signInAccount('Editor account');
        $profile = StartProfileKey::fromString('agent');
        $bindingId = $this->journal->openScriptEditor($profile);
        $agent = $this->journal->scriptEditorOf($profile);
        $before = $this->journal->scriptEditorBinding($agent, $bindingId)->generation;

        $this->journal->asSystem(new AdmitEditorMessageCommand($agent->id, 'binding-it-never-held'));

        $binding = $this->journal->scriptEditorBinding($agent, $bindingId);

        $this->assertSame($before, $binding->generation);
    }
}
