<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\UserReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UserReader::class)]
final class UserReaderTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_only_users_are_read_by_name_and_among_other_actors(): void
    {
        $owners = $this->app->make(JournalOwners::class);

        $this->assertTrue($owners->first()->isEmpty());

        $this->dispatch(new CreateFirstUserCommand('Grace', 'Hopper', 'grace@example.com', 'secret-words'));

        $owner = $owners->first()->get();
        $agent = $this->agentActor();
        $users = $this->app->make(UserReader::class);

        $this->assertSame('Grace Hopper', $owner->name());
        $this->assertContains('Grace Hopper', self::namesOf($users->all()));
        $this->assertSame(['Grace Hopper'], self::namesOf($users->among([$agent->actorId(), $owner->actorId()])));
        $this->assertSame([], $users->among([$agent->actorId(), 'nobody']));
    }

    public function test_the_ids_are_read_once_until_a_user_comes_or_goes(): void
    {
        $first = $this->newActor();
        $users = $this->app->make(UserReader::class);

        $this->assertSame([$first->actorId()], $users->ids());

        DB::enableQueryLog();

        $users->ids();

        $this->assertSame([], DB::getQueryLog());

        $second = $this->newActor();

        $this->assertEqualsCanonicalizing([$first->actorId(), $second->actorId()], $users->ids());

        $second->delete();

        $this->assertSame([$first->actorId()], $users->ids());
    }

    public function test_a_program_that_never_ends_hears_of_a_user_another_one_added(): void
    {
        $users = $this->app->make(UserReader::class);

        $this->assertSame([], $users->ids());

        // The other program renews the ids in the cache they share, without a word to this one.
        Cache::put('users:ids', ['added']);

        $this->assertSame(['added'], $users->ids());
    }

    /**
     * @param  list<Actor>  $actors
     * @return list<string>
     */
    private static function namesOf(array $actors): array
    {
        return array_map(static fn (Actor $actor): string => $actor->name(), $actors);
    }
}
