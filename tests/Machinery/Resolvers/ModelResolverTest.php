<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Access\Models\User;
use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Access\UserResolver;
use App\Support\Resolver\Exceptions\RecordSelectionRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;
use Throwable;

/**
 * How a subject resolver reads by id, by page and under a lock, pinned before reads move to declared scopes: each id is
 * read once in key order, the first missing one is refused with its id in lower case, a page of ids counts every id
 * asked for and refuses a missing one off the page, a locked read locks its records, and a bare subject reads nothing.
 */
#[TestsMachinery(ModelResolver::class)]
final class ModelResolverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_many_ids_read_each_record_once_in_key_order_whatever_their_case_and_repeats(): void
    {
        [$first, $second] = $this->usersInKeyOrder();
        $capitalSecond = strtoupper($second->id);

        $users = UserResolver::manyById($capitalSecond, $first->id, $second->id, $first->id)->resolve();

        $this->assertSame([$first->id, $second->id], $users->pluck('id')->all());
    }

    public function test_the_first_missing_of_many_ids_is_refused_with_its_id_in_lower_case(): void
    {
        [$first] = $this->usersInKeyOrder();
        $missingId = strtoupper(Str::lower((string) Str::ulid()));

        $this->assertThrows(
            fn () => UserResolver::manyById($first->id, $missingId)->resolve(),
            self::refusesMissing(strtolower($missingId)),
        );
    }

    public function test_an_optional_id_no_record_has_is_empty_and_one_is_refused(): void
    {
        $missingId = Str::lower((string) Str::ulid());

        $this->assertTrue(UserResolver::optionalById($missingId)->resolve()->isEmpty());
        $this->assertThrows(
            fn () => UserResolver::oneById($missingId)->resolve(),
            self::refusesMissing($missingId),
        );
    }

    public function test_a_page_of_ids_counts_every_id_and_refuses_a_missing_one_off_the_page(): void
    {
        [$first, $second] = $this->usersInKeyOrder();
        $missingId = Str::lower((string) Str::ulid());
        $firstPage = new RecordPage(1, 1);

        $page = UserResolver::pageById($firstPage, $first->id, $second->id)->resolve();

        $this->assertSame([2, [$first->id]], [$page->total(), $page->pluck('id')->all()]);
        $this->assertThrows(
            fn () => UserResolver::pageById($firstPage, $first->id, $missingId)->resolve(),
            self::refusesMissing($missingId),
        );
    }

    public function test_a_locked_read_locks_its_records(): void
    {
        [$first] = $this->usersInKeyOrder();
        DB::enableQueryLog();

        UserResolver::locking()->oneById($first->id)->resolve();

        $statements = array_column(DB::getQueryLog(), 'query');
        $this->assertNotEmpty(array_filter($statements, self::locksRecords(...)));
    }

    public function test_a_bare_subject_made_for_its_scopes_reads_nothing_and_is_refused(): void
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
