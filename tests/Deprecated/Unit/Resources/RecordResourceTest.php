<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Resources;

use App\Messages\Models\Upload;
use App\Deprecated\Skills\Models\Skill;
use Illuminate\Support\Str;
use Tests\Deprecated\TestCase;

final class RecordResourceTest extends TestCase
{
    public function test_a_stored_actor_keeps_the_public_resource_fields(): void
    {
        $actorId = (string) Str::ulid();
        $upload = new Upload()->newFromBuilder([
            'id' => (string) Str::ulid(),
            'actor_type' => 'user',
            'actor_id' => $actorId,
            'name' => 'attachment',
            'mime_type' => 'text/plain',
            'size' => 42,
            'message_id' => null,
            'created_at' => null,
            'updated_at' => null,
        ]);

        $output = $upload->asResource()->toArray();

        $this->assertSame($actorId, $output['actorId']);
        $this->assertSame('user', $output['actorType']);
        $this->assertArrayNotHasKey('actor', $output);
    }

    public function test_a_stored_number_keeps_the_public_resource_fields(): void
    {
        $group = (string) Str::ulid();
        $skill = new Skill()->newFromBuilder([
            'id' => (string) Str::ulid(),
            'number_group_id' => $group,
            'number' => 42,
            'key' => 'sample',
            'owner_type' => 'user',
            'owner_id' => (string) Str::ulid(),
            'environment' => null,
            'retired_at' => null,
            'created_at' => null,
            'updated_at' => null,
        ]);

        $output = $skill->asResource()->toArray();

        $this->assertSame($group, $output['numberGroupId']);
        $this->assertSame(42, $output['number']);
        $this->assertArrayNotHasKey('recordNumber', $output);
    }
}
