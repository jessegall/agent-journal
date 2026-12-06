<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Access\Models\User;
use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A subject's records picked out by a scope answer the one record they hold, or throw the refusal the caller gave.
 */
#[TestsMachinery(ScopedRecordSelection::class)]
final class ScopedRecordSelectionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_resolve_or_throw_gives_the_record_the_scope_holds(): void
    {
        $owner = $this->journal->owner()->ownerUser();
        $refusal = RecordUnavailable::inScope(User::class);

        $found = UserResolver::withEmail($owner->email)->resolveOrThrow($refusal);

        $this->assertSame($owner->id, $found->id);
    }

    public function test_resolve_or_throw_throws_the_refusal_when_the_scope_holds_none(): void
    {
        $refusal = RecordUnavailable::inScope(User::class);

        $this->assertThrows(
            fn () => UserResolver::withEmail('nobody@example.test')->resolveOrThrow($refusal),
            RecordUnavailable::class,
        );
    }
}
