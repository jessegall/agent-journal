<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;

/**
 * Why the Docker of a project is not there yet, in the few words its agent and its page show; none once it started.
 */
final readonly class DockerStartNotes
{
    /**
     * How long a note is kept, in seconds.
     */
    private const int KEPT_SECONDS = 3600;

    /**
     * The most characters of a failure a note holds.
     */
    private const int FAILURE_CHARACTER_LIMIT = 150;

    public function __construct(private Repository $cache) {}

    /**
     * Notes that a start was asked for, unless one that is further or failed is noted already.
     */
    public function waits(string $projectId): void
    {
        $this->cache->add(self::keyOf($projectId), __('projects.docker.start_waiting'), self::KEPT_SECONDS);
    }

    /**
     * Notes that the start is being made.
     */
    public function starts(string $projectId): void
    {
        $this->cache->put(self::keyOf($projectId), __('projects.docker.start_starting'), self::KEPT_SECONDS);
    }

    /**
     * Notes what the start failed with.
     */
    public function failed(string $projectId, string $failure): void
    {
        $words = Str::limit(Str::squish($failure), self::FAILURE_CHARACTER_LIMIT);
        $note = __('projects.docker.start_failed', ['words' => $words]);

        $this->cache->put(self::keyOf($projectId), $note, self::KEPT_SECONDS);
    }

    /**
     * Forgets the note.
     */
    public function started(string $projectId): void
    {
        $this->cache->forget(self::keyOf($projectId));
    }

    /**
     * The note of the project, if any.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    public function of(string $projectId): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($projectId)));
    }

    /**
     * Where the note of the project is kept.
     */
    private static function keyOf(string $projectId): string
    {
        return "projects.docker-start.{$projectId}";
    }
}
