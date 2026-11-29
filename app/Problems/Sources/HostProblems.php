<?php

declare(strict_types=1);

namespace App\Problems\Sources;

use App\Models\Hosts\HostInstruction;
use App\Models\Projects\Host;
use App\Problems\Contracts\ProblemSource;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemType;
use App\Problems\ProblemScanContext;
use App\Problems\Values\LockedProblemSource;
use App\Problems\Values\ProblemCheck;
use App\Problems\Values\ProblemObservation;
use App\Problems\Values\ProblemSubject;
use App\Problems\Values\ProblemText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Turns the hosts' neutral facts into problems, the one place that does: a genuine call failure past a minute is a
 * link error, a contained host quiet for two minutes a warning, and a connected host on another release than the
 * published one a release warning. Heartbeat silence alone is never a problem, so a sleeping host shows none.
 */
final readonly class HostProblems implements ProblemSource
{
    private const int CHUNK_LIMIT = 100;

    private const string LOG_COMMAND = 'docker compose logs agent-host --tail 50';

    public function candidates(ProblemScanContext $scan): iterable
    {
        yield from $this->subjects(ProblemType::HostLink, Host::query()->linkFailingBefore($scan->linkCutoff()));

        yield from $this->subjects(ProblemType::HostQuiet, Host::query()->containedSilentBefore($scan->quietCutoff()));

        if ($scan->publishedRelease !== null) {
            yield from $this->subjects(
                ProblemType::HostRelease,
                Host::query()->runningAnotherReleaseThan($scan->publishedRelease),
            );
        }
    }

    /**
     * Locks the host, then its awaited upgrade instruction, and checks the subject as the candidates are chosen.
     */
    public function lockSubject(ProblemSubject $subject, ProblemScanContext $scan): LockedProblemSource
    {
        $host = Host::query()->whereKey($subject->id)->lockForUpdate()->first();

        if ($host === null) {
            return new LockedProblemSource(ProblemCheck::absent('The host was removed.'), null);
        }

        $instruction = $host->upgrade_instruction_id === null
            ? null
            : HostInstruction::query()->whereKey($host->upgrade_instruction_id)->lockForUpdate()->first();

        return new LockedProblemSource($this->check($subject, $host, $scan), $instruction);
    }

    private function check(ProblemSubject $subject, Host $host, ProblemScanContext $scan): ProblemCheck
    {
        if ($host->isRevoked()) {
            return ProblemCheck::absent('The host was revoked.');
        }

        return match ($subject->type) {
            ProblemType::HostLink => $this->link($subject, $host, $scan),
            ProblemType::HostQuiet => $this->quiet($subject, $host, $scan),
            ProblemType::HostRelease => $this->release($subject, $host, $scan),
            ProblemType::InstallationService => ProblemCheck::unavailable(),
        };
    }

    /**
     * A genuine failure past its grace is an error; a younger one may be a failure that came back, so it changes
     * nothing until its grace ends.
     */
    private function link(ProblemSubject $subject, Host $host, ProblemScanContext $scan): ProblemCheck
    {
        $failure = $host->link_failure;

        if ($failure === null) {
            return ProblemCheck::absent('A call on its failing route went through.');
        }

        if (! $host->hasLinkFailureBefore($scan->linkCutoff())) {
            return ProblemCheck::unavailable();
        }

        $name = ProblemText::name($host->installation_name);
        $isUnreachable = $failure->status === 0;

        return ProblemCheck::present(new ProblemObservation(
            $subject,
            ProblemSeverity::Error,
            "Host {$name}",
            $failure->since,
            "The host {$name} has failed to reach the journal since {$failure->since->format('H:i')}",
            $isUnreachable ? ProblemReason::CallUnreachable : ProblemReason::CallRefused,
            $isUnreachable
                ? 'The host could not reach the journal.'
                : "The journal refused the host's call (status {$failure->status}).",
            'Check that the machine is awake and online. It clears by itself once a call on that route goes through.',
            null,
            null,
        ));
    }

    /**
     * A contained host quiet past its grace is a warning, unless its calls fail long enough to be a link error.
     */
    private function quiet(ProblemSubject $subject, Host $host, ProblemScanContext $scan): ProblemCheck
    {
        if ($host->hasLinkFailureBefore($scan->linkCutoff())) {
            return ProblemCheck::absent('Its calls fail, which shows as a link error.');
        }

        if (! $host->hasContainedSilenceBefore($scan->quietCutoff()) || $host->last_answered_at === null) {
            return ProblemCheck::absent('It called the journal again.');
        }

        return ProblemCheck::present(new ProblemObservation(
            $subject,
            ProblemSeverity::Warning,
            'Host '.ProblemText::name($host->installation_name),
            $host->last_answered_at,
            "The journal's own host has not called the journal since {$host->last_answered_at->format('H:i')}",
            ProblemReason::ContainedQuiet,
            "The journal's own host stopped calling the journal.",
            "Read the host container's log on the journal's machine. It clears by itself once the host calls again.",
            self::LOG_COMMAND,
            null,
        ));
    }

    /**
     * A connected host on another release than the published one; with no published release, or a host that has not
     * named its release yet, no problem is reported.
     */
    private function release(ProblemSubject $subject, Host $host, ProblemScanContext $scan): ProblemCheck
    {
        $published = $scan->publishedRelease;

        if ($host->arrangement->isContained()) {
            return ProblemCheck::absent('A contained host runs the journal\'s own image.');
        }

        if ($published === null || $host->release === null) {
            return ProblemCheck::unavailable();
        }

        if ($host->release === $published) {
            return ProblemCheck::absent("The host runs release {$published} now.");
        }

        $name = ProblemText::name($host->installation_name);
        $running = ProblemText::name($host->release);

        return ProblemCheck::present(new ProblemObservation(
            $subject,
            ProblemSeverity::Warning,
            "Host {$name}",
            $scan->now(),
            "The host {$name} runs release {$running}, not the journal's {$published}",
            ProblemReason::ReleaseMismatch,
            "It runs release {$running}; the journal publishes {$published}.",
            'Fix asks the host to upgrade itself while it has no running work. Or update it from its machine with '
                .'the journal command line\'s upgrade instructions.',
            null,
            $published,
        ));
    }

    /**
     * The unrevoked hosts the query names that have no active occurrence of the type, by id in bounded chunks.
     *
     * @param  Builder<Host>  $hosts
     * @return list<ProblemSubject>
     */
    private function subjects(ProblemType $type, Builder $hosts): array
    {
        $withoutActive = $hosts->unrevoked()->whereNotExists(fn (QueryBuilder $problems) => $problems
            ->selectRaw('1')
            ->from('problems')
            ->whereRaw('problems.active_key = ? || hosts.id', ["{$type->value}:"]));

        $subjects = [];

        $withoutActive->chunkById(self::CHUNK_LIMIT, function (Collection $hosts) use ($type, &$subjects): void {
            foreach ($hosts as $host) {
                $subjects[] = new ProblemSubject($type, $host->id);
            }
        });

        return $subjects;
    }
}
