<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Links;

use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Exceptions\UnknownLinkType;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Deprecated\TestCase;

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
            $this->expectException(ValidationException::class);
        }

        RecordIdentity::read('App\\Agents\\Models\\Agent', (string) Str::ulid());
    }

    private function records(): RecordRegistry
    {
        return $this->app->make(RecordRegistry::class);
    }
}
