<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Middleware;

use App\Engine\Actors\Contracts\CurrentActor;
use Closure;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Lets in the journal that holds the key of the link in the address, for that link alone, and acts as who shared the
 * chat here while it is answered.
 */
final readonly class ActAsJournalLinkMiddleware
{
    /**
     * How many questions of one link are answered in a minute.
     */
    private const int QUESTIONS_PER_MINUTE = 120;

    /**
     * How long, in seconds, a count lasts.
     */
    private const int MINUTE = 60;

    public function __construct(private RateLimiter $limiter, private CurrentActor $current) {}

    /**
     * Refuses a wrong key, too many questions and a link that ended.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $link = $this->linkOpenedBy($request);

        $this->count($link);

        if ($link->hasEnded()) {
            throw ContractRefused::because(JournalLinkRefused::impossibleStep());
        }

        return $this->current->actingAs($link->actor_id, static fn (): Response => $next($request));
    }

    /**
     * The link in the address, when the key opens it.
     */
    private function linkOpenedBy(Request $request): JournalLink
    {
        $key = (string) $request->bearerToken();

        return JournalLink::query()
            ->whereKey($request->route('link'))
            ->option()
            ->filter(static fn (JournalLink $link): bool => $link->isOpenedBy($key))
            ->getOrThrow(ContractRefused::wrongKey());
    }

    /**
     * Counts one question of the link, refused when the minute's limit is reached.
     */
    private function count(JournalLink $link): void
    {
        $name = "journal-link:{$link->id}";

        if ($this->limiter->tooManyAttempts($name, self::QUESTIONS_PER_MINUTE)) {
            throw new TooManyRequestsHttpException($this->limiter->availableIn($name));
        }

        $this->limiter->hit($name, self::MINUTE);
    }
}
