<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Resolvers\Access\UserResolver;
use App\Deprecated\Resolvers\Records\AssignmentRecordResolver;
use App\Deprecated\Support\Resolver\Exceptions\RecordSelectionRefused;
use App\Deprecated\Support\Resolver\ModelResolver;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;
use Throwable;

/**
 * How a target resolver reads by id, by page, under a lock and for existence: each id once in key order, a missing id
 * refused in lower case, a page counting every id, a locked read locking, existence reading no record, a bare target
 * reading nothing.
 */
#[TestsMachinery(ModelResolver::class)]
final class ModelResolverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_many_ids_read_each_record_once_in_key_order_whatever_their_case_and_repeats(): void
    {
        [$first, $second] = $this->usersInKeyOrder();
        $capitalSecond = strtoupper($second->id);

        $users = UserResolver::collection($capitalSecond, $first->id, $second->id, $first->id)->resolve();

        $this->assertSame([$first->id, $second->id], $users->pluck('id')->all());
    }

    public function test_ids_given_in_nested_lists_read_the_same_records_as_ids_given_one_by_one(): void
    {
        [$first, $second] = $this->usersInKeyOrder();

        $users = UserResolver::collection([$second->id, [$first->id]], $first->id)->resolve();

        $this->assertSame([$first->id, $second->id], $users->pluck('id')->all());
    }

    public function test_ids_no_record_has_are_skipped_when_missing_ids_are_ignored(): void
    {
        [$first] = $this->usersInKeyOrder();
        $missingId = Str::lower((string) Str::ulid());

        $users = UserResolver::collection($missingId, $first->id)->ignoringMissing()->resolve();

        $this->assertSame([$first->id], $users->pluck('id')->all());
    }

    public function test_the_first_missing_of_many_ids_is_refused_with_its_id_in_lower_case(): void
    {
        [$first] = $this->usersInKeyOrder();
        $missingId = strtoupper(Str::lower((string) Str::ulid()));

        $expectedClass = self::refusesMissing(strtolower($missingId));
        $this->assertThrows(
            fn () => UserResolver::collection($first->id, $missingId)->resolve(),
            $expectedClass,
        );
    }

    public function test_an_optional_id_no_record_has_is_empty_and_one_is_refused(): void
    {
        $missingId = Str::lower((string) Str::ulid());

        $this->assertTrue(UserResolver::option($missingId)->resolve()->isEmpty());
        $expectedClass = self::refusesMissing($missingId);
        $this->assertThrows(
            fn () => UserResolver::one($missingId)->resolve(),
            $expectedClass,
        );
    }

    public function test_a_locked_read_locks_its_records(): void
    {
        [$first] = $this->usersInKeyOrder();
        DB::enableQueryLog();

        UserResolver::one($first->id)->locked()->resolve();

        $statements = array_column(DB::getQueryLog(), 'query');
        $this->assertNotEmpty(array_filter($statements, self::locksRecords(...)));
    }

    public function test_an_existence_validation_reads_no_record(): void
    {
        [$first] = $this->usersInKeyOrder();
        $missingId = Str::lower((string) Str::ulid());
        DB::enableQueryLog();

        $found = UserResolver::option(strtoupper($first->id))->exists();
        $absent = UserResolver::collection($missingId)->exists();

        $statements = array_column(DB::getQueryLog(), 'query');
        $this->assertSame([true, false], [$found, $absent]);
        $this->assertSame($statements, array_values(array_filter($statements, self::readsExistence(...))));
    }

    public function test_a_reader_made_from_a_hand_written_read_refuses_to_say_whether_records_exist(): void
    {
        $this->assertThrows(fn () => AssignmentRecordResolver::assignmentsFor('assignment-one')->exists(), RecordSelectionRefused::class);
    }

    public function test_a_bare_target_made_for_its_scopes_reads_nothing_and_is_refused(): void
    {
        $this->assertThrows(fn () => new UserResolver()->resolve(), RecordSelectionRefused::class);
    }

    /**
     * Two users, the first of them the one with the lower key.
     *
     * @return array{User, User}
     */
    private function usersInKeyOrder(): array
    {
        $made = [$this->journal->createUser('Ada'), $this->journal->createUser('Grace')];
        usort($made, fn (User $left, User $right) => strcmp($left->id, $right->id));

        return [$made[0], $made[1]];
    }

    private static function readsExistence(string $statement): bool
    {
        return str_starts_with($statement, 'select exists(');
    }

    private static function locksRecords(string $statement): bool
    {
        return str_contains($statement, ' for update');
    }

    /**
     * Whether a failure is the refusal of a missing user with exactly this id.
     *
     * @return Closure(Throwable): bool
     */
    private static function refusesMissing(string $id): Closure
    {
        return fn (Throwable $failure): bool => $failure instanceof ModelMissing
            && $failure->model === User::class
            && $failure->id === $id;
    }
}
