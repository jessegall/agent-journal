<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Skills;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\Events\SkillRead;
use App\Deprecated\Skills\Models\SkillReadEntry;
use App\Deprecated\Skills\Support\SkillReadCodec;
use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * A skill read written for a later delivery reads back as the same read, its origin and conversation included.
 */
#[TestsMachinery(SkillReadCodec::class)]
final class SkillReadCodecTest extends TestCase
{
    public function test_a_read_written_and_read_back_is_the_same_read(): void
    {
        $entry = new RecordIdentity(SkillReadEntry::linkType(), '01jzzzzzzzzzzzzzzzzzzzzzzz');
        $address = FactAddress::agentIn('01jyyyyyyyyyyyyyyyyyyyyyyy', '01jxxxxxxxxxxxxxxxxxxxxxxx');
        $agent = ActorReference::forAgent('01jyyyyyyyyyyyyyyyyyyyyyyy');
        $moment = CarbonImmutable::parse('2026-12-04 14:00:00.123456');
        $origin = ChangeOrigin::of($entry->id, $entry, $moment, $agent, $address);
        $read = new SkillRead('session', 'journal', ReadEvidence::FullFileRead, 7, $origin);
        $codec = new SkillReadCodec();

        $fields = json_decode(json_encode($codec->encode($read), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        $back = $codec->decode($fields, $codec->version());

        $this->assertEquals($read, $back);
        $this->assertSame(Inbox::linkType(), $back->origin->address?->inbox->type);
        $this->assertTrue($moment->equalTo($back->origin->occurredAt()));
    }
}
