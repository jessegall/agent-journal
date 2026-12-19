<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationRoot;

/**
 * Reads the journal's text an agent is given: from the version it has in use, or as it would be composed now when it
 * has none yet.
 */
final readonly class PublishedTextReader
{
    /**
     * The file name.
     */
    private const string FILE_NAME = 'AGENTS.md';

    public function __construct(
        private PublishedFileReader $published,
        private AgentFileGatherer $gatherer,
        private ActorResolver $actors,
    ) {}

    /**
     * The journal's text of the agent; none when it is given none.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function textOf(string $actorId): Option
    {
        $path = PublicationPath::of(PublicationRoot::ProgramHome, self::FILE_NAME);

        if ($this->published->hasVersionInUse($actorId)) {
            return $this->published->read($actorId, $path);
        }

        return $this->composedTextOf($actorId, $path);
    }

    /**
     * The journal's text of the version the agent has in use; none without one.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function pinnedTextOf(string $actorId): Option
    {
        $path = PublicationPath::of(PublicationRoot::ProgramHome, self::FILE_NAME);

        return $this->published->read($actorId, $path);
    }

    /**
     * The text of the file at the path as the agent's files would be composed now.
     *
     * @param  string  $actorId
     * @param  PublicationPath  $path
     * @return Option<string>
     */
    private function composedTextOf(string $actorId, PublicationPath $path): Option
    {
        $files = $this->gatherer->filesFor(PublicationRequest::of($this->actors->actorOf($actorId)));
        $key = $path->key();
        $found = array_values(array_filter($files, static fn (AgentFile $file): bool => $file->destination()->key() === $key));

        return Option::fromArraysValue($found, 0)->map(self::contentsOf(...));
    }

    /**
     * The file's text.
     */
    private static function contentsOf(AgentFile $file): string
    {
        return $file->contents();
    }
}
