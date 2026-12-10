<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Sessions;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Sessions\States\Support\SessionBaseStateFactory;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\Support\Storage\FrameRecord;
use App\Deprecated\Support\Storage\FrameRecordList;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A stack stored before the root was its bottom gains the root under it and the base states its enabled domains
 * contribute right above, every frame it had kept as it was; a stack that has them all is given back as it is.
 */
#[TestsMachinery(SessionBaseStateFactory::class)]
final class SessionBaseStateFactoryTest extends TestCase
{
    use RefreshHookDatabase;
    use ResolvesTargetStacks;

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
        $opened = self::pushableStackOf($session->target)->frames->all();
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

        $baseStates = $this->app->make(SessionBaseStateFactory::class);
        $upgraded = $baseStates->rooted(new FrameRecordList($withoutRoot), $session->target);

        $expected = array_map(fn (FrameRecord $record) => $record->typeKey, $opened);
        $actual = array_map(fn (FrameRecord $record) => $record->typeKey, $upgraded->all());
        $this->assertSame(
            $expected,
            $actual,
        );
        $kept = array_values(array_filter(
            $upgraded->all(),
            fn (FrameRecord $record) => ! in_array($record->typeKey, ['core.root', 'rules.rules', 'memory.memories'], true),
        ));
        $this->assertEquals($withoutRoot[0]->aboveTheBottom(), $kept[0]);
        $this->assertSame(array_slice($withoutRoot, 1), array_slice($kept, 1));
        $this->assertSame($upgraded, $baseStates->rooted($upgraded, $session->target));
    }
}
