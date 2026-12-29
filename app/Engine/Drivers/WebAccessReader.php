<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Contracts\WebAccess;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads whether an actor's agent starts with the tools of its driver that open web pages, however that driver is started.
 */
#[Scoped]
final readonly class WebAccessReader
{
    public function __construct(private Journal $journal) {}

    /**
     * Whether the agent opens web pages: nothing refuses it the web.
     */
    public function allowsWeb(string $actorId): bool
    {
        $accesses = $this->journal->extensions()->implementing(WebAccess::class)->make();

        return array_all($accesses, static fn (WebAccess $access): bool => $access->allowsWeb($actorId));
    }
}
