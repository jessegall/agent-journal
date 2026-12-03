<?php

declare(strict_types=1);

namespace Tests\Machinery\Sessions;

use App\Agents\Models\AgentStackRow;
use App\Domains\DomainRegistry;
use App\Sessions\States\Support\SessionStateLifecycle;
use App\Support\Storage\FrameRecord;
use App\Support\Storage\FrameRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A stack stored before the root was its bottom gains the root under it and the base states its enabled domains
 * contribute right above, every frame it had kept as it was; a stack that has them all is given back as it is.
 */
#[TestsMachinery(SessionStateLifecycle::class)]
final class SessionStateLifecycleStackUpgradeTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * Every installed domain, so the states the domains give every session above the root are added.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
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
            [
                'core.root',
                'memory.memories',
                'rules.rules',
                ...array_map(fn (FrameRecord $record) => $record->typeKey, $withoutRoot),
            ],
            array_map(fn (FrameRecord $record) => $record->typeKey, $upgraded->all()),
        );
        $this->assertSame($withoutRoot[0]->id, $upgraded->all()[3]->id);
        $this->assertFalse($upgraded->all()[3]->isBottom);
        $this->assertSame($upgraded, $lifecycle->rooted($upgraded, $session->target));
    }
}
