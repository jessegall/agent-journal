<?php

declare(strict_types=1);

namespace Tests\Unit\Links;

use App\Records\Contracts\RecordRepository;
use App\Records\Exceptions\UnknownLinkType;
use App\Records\Models\Link;
use App\Sharing\Exceptions\InvalidRecordIdentity;
use App\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Core reads and links records of every domain through the providers their owners register, and never lets a
 * record the actor may not read show itself, not even as a missing link.
 */
final class RecordLinksTest extends TestCase
{
    public function test_an_unknown_alias_and_a_class_name_are_refused_before_any_class_is_resolved(): void
    {
        try {
            $this->records()->card(new RecordIdentity('fake.thing', (string) Str::ulid()));
            $this->fail('An unknown alias was read.');
        } catch (UnknownLinkType) {
            $this->expectException(InvalidRecordIdentity::class);
        }

        new RecordIdentity('App\\Agents\\Models\\Agent', (string) Str::ulid());
    }

    private function records(): RecordRepository
    {
        return $this->app->make(RecordRepository::class);
    }
}
