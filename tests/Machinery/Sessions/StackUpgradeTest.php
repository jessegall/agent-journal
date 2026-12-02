<?php

declare(strict_types=1);

namespace Tests\Machinery\Sessions;

use App\Models\Agents\AgentStackRow;
use App\Sessions\States\Support\SessionStateLifecycle;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use Domain\Memory\MemoryDomain;
use Domain\Rules\RulesDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A stack stored before the root was its bottom gains the root under it and the base states its enabled domains
 * contribute right above, every frame it had kept as it was; a stack that has them all is given back as it is.
 */
#[TestsMachinery(SessionStateLifecycle::class)]
final class StackUpgradeTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * Rules and Memory, whose states every session opens with above the root.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class, MemoryDomain::class);
    }

    public function test_a_stack_without_its_root_and_base_states_gains_them_and_keeps_its_frames(): void
    {
        $this->journal->owner()->agent('Writer');
        $session = $this->journal->sessionOf('Writer');
        $opened = AgentStackRow::findLockedAuthorizedFor($session->target)->frames->all();
        $withoutRoot = array_values(array_filter(
            $opened,
            fn (FrameRecord $record) => ! in_array($record->typeKey, ['core.root', 'rules.rules', 'memory.memories'], true),
        ));
        $withoutRoot[0] = new FrameRecord(
            $withoutRoot[0]->id,
            $withoutRoot[0]->typeKey,
            $withoutRoot[0]->subject,
            true,
            $withoutRoot[0]->schemaVersion,
            $withoutRoot[0]->enteredAt,
            $withoutRoot[0]->values,
        );

        $lifecycle = $this->app->make(SessionStateLifecycle::class);
        $upgraded = $lifecycle->rooted(new FrameRecords($withoutRoot), $session->target);

        $this->assertSame(
            ['core.root', 'memory.memories', 'rules.rules', 'core.profile', 'core.sessions.turn'],
            array_map(fn (FrameRecord $record) => $record->typeKey, $upgraded->all()),
        );
        $this->assertSame($withoutRoot[0]->id, $upgraded->all()[3]->id);
        $this->assertFalse($upgraded->all()[3]->isBottom);
        $this->assertSame($upgraded, $lifecycle->rooted($upgraded, $session->target));
    }
}
