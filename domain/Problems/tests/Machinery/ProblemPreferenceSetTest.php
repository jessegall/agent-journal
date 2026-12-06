<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use App\Access\Contracts\JournalAdmission;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\ProblemVersion;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemIgnoreResolver;
use Domain\Problems\Support\ProblemPreferenceSet;
use Domain\Problems\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * The owner's choices decide which problems the console hides.
 */
#[TestsMachinery(ProblemPreferenceSet::class)]
final class ProblemPreferenceSetTest extends TestCase
{
    use RefreshHookDatabase;

    private const string HOST = '01JHOST0000000000000000001';

    private ActorReference $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->owner = $this->app->make(JournalAdmission::class)->owner();
    }

    public function test_an_ignore_wins_until_the_digest_changes_and_survives_a_repeat(): void
    {
        $problem = Problem::create($this->observation());
        $this->preferences()->ignore($this->owner, new ProblemVersion($problem->id, $problem->version));
        $ignored = ProblemIgnoreResolver::isIgnoredBy($problem, $this->owner)->resolve();

        $problem->recordObservation($this->observation(since: '2026-11-28 16:00:00'));
        $afterRepeat = ProblemIgnoreResolver::isIgnoredBy($problem, $this->owner)->resolve();
        $problem->recordObservation($this->observation(release: '6.3.0'));

        $this->assertSame([true, true], [$ignored, $afterRepeat]);
        $this->assertFalse(ProblemIgnoreResolver::isIgnoredBy($problem, $this->owner)->resolve());
    }

    public function test_show_and_show_all_remove_only_the_owners_ignores(): void
    {
        $first = Problem::create($this->observation());
        $second = Problem::create($this->observation(host: '01JHOST0000000000000000002'));
        $other = ActorReference::forUser('01JOTHER000000000000000001');
        $this->preferences()->ignore($this->owner, new ProblemVersion($first->id, $first->version));
        $this->preferences()->ignore($this->owner, new ProblemVersion($second->id, $second->version));
        $this->preferences()->ignore($other, new ProblemVersion($first->id, $first->version));

        $this->preferences()->show($this->owner, new ProblemVersion($first->id, $first->version));
        $shownOne = [
            ProblemIgnoreResolver::isIgnoredBy($first, $this->owner)->resolve(),
            ProblemIgnoreResolver::isIgnoredBy($second, $this->owner)->resolve(),
        ];
        $this->preferences()->showAll($this->owner);

        $this->assertSame([false, true], $shownOne);
        $this->assertFalse(ProblemIgnoreResolver::isIgnoredBy($second, $this->owner)->resolve());
        $this->assertTrue(ProblemIgnoreResolver::isIgnoredBy($first, $other)->resolve());
    }

    public function test_a_stale_version_is_refused(): void
    {
        $problem = Problem::create($this->observation());
        $problem->recordObservation($this->observation(release: '6.3.0'));

        $this->assertThrows(
            fn () => $this->preferences()->ignore($this->owner, new ProblemVersion($problem->id, 1)),
            ProblemRefused::class,
        );
    }

    private function preferences(): ProblemPreferenceSet
    {
        return $this->app->make(ProblemPreferenceSet::class);
    }

    private function observation(
        string $host = self::HOST,
        string $since = '2026-11-28 15:00:00',
        string $release = '6.2.0',
    ): ProblemObservation {
        return new ProblemObservation(
            new ProblemSubject(ProblemType::InstallationService, $host),
            ProblemSeverity::Warning,
            'Host mac-1.home',
            CarbonImmutable::parse($since),
            'The host mac-1.home runs release 6.1.4',
            ProblemReason::ReleaseMismatch,
            "It runs release 6.1.4; the journal publishes {$release}.",
            'Fix asks the host to upgrade itself while it has no running work.',
            null,
            $release,
        );
    }
}
