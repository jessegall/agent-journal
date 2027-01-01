<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Instructions\InstructionFileSource;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Dto\PublicationRequest;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Reads the journal's text an agent is given: from the version it has in use, or as it would be composed now when it
 * has none yet.
 */
#[Scoped]
final readonly class PublishedTextReader implements Contracts\PublishedTextReader
{
    public function __construct(
        private PublishedFileReader $published,
        private InstructionFileSource $instructions,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textOf(string $actorId): Option
    {
        $path = InstructionFileSource::path();

        foreach ($this->published->digestInUse($actorId) as $digest) {
            return $this->published->readIn($actorId, $digest, $path);
        }

        return $this->composedTextOf($actorId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pinnedTextOf(string $actorId): Option
    {
        $path = InstructionFileSource::path();

        return $this->published->read($actorId, $path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function versionOf(string $actorId): Option
    {
        return $this->published->digestInUse($actorId);
    }

    /**
     * The instruction text as it would be composed now.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function composedTextOf(string $actorId): Option
    {
        $actor = $this->actors->actorOf($actorId);
        $request = PublicationRequest::of($actor);
        $file = $this->instructions->fileFor($request);

        return new Some($file->contents());
    }
}
