<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Journal;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Http\Contracts\SenderSource;
use Illuminate\Http\Request;

/**
 * Reads from the headers of a request alone whether the journal knows who sends it.
 */
final readonly class SenderReader
{
    /**
     * The header in which the front door names the address the request is for.
     */
    private const string ADDRESS = 'X-Forwarded-Uri';

    public function __construct(private Journal $journal, private ShellSegmentReader $processes) {}

    /**
     * Whether a user, a run, a process or a source of the domains sent it.
     */
    public function isKnown(Request $request): bool
    {
        return $request->user() !== null
            || DriverRun::query()->issuedToken((string) $request->bearerToken())->exists()
            || $this->isKnownProcess($request)
            || $this->isKnownToADomain($request);
    }

    /**
     * Whether a process sent it, with its id and its key as name and password.
     */
    private function isKnownProcess(Request $request): bool
    {
        $processId = (string) $request->getUser();
        $token = (string) $request->getPassword();

        return $this->processes->actorWithProcessToken($processId, $token)->isDefined();
    }

    /**
     * Whether one of the sources gave out the key it was sent with.
     */
    private function isKnownToADomain(Request $request): bool
    {
        $sources = $this->journal->extensions()->implementing(SenderSource::class)->make();
        $address = (string) $request->header(self::ADDRESS);

        return array_any($sources, static fn (SenderSource $source): bool => $source->knows($request, $address));
    }
}
