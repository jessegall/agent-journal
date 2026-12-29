<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Dto\PublishedInstructionFile;
use App\Engine\Options\None;
use App\Engine\Publishing\Contracts\AgentEditReader;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Publishing\Contracts\ShippedFileSource;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\EditedText;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Generator;
use Override;

/**
 * Gives a container agent the journal's composed text as one AGENTS.md, which its driver reads from its home file.
 */
final readonly class InstructionFileSource implements ShippedFileSource
{
    private const string FILE_NAME = 'AGENTS.md';

    public function __construct(
        private InstructionComposer $composer,
        private PublishedFileReader $published,
        private AgentEditReader $agentEdits,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): Generator
    {
        yield $this->fileFor($request);
    }

    /**
     * The journal's instruction file for the actor, with any edits kept by an automatic publication.
     */
    public function fileFor(PublicationRequest $request): AgentFile
    {
        $path = self::path();
        $pieces = $this->composer->readingOrderFor($request->actor);

        if ($request->isAutomatic()) {
            $textInUse = $this->published->read($request->actor->actorId(), $path);

            $fileInUse = $textInUse->map(PublishedInstructionFile::fromText(...))
                ->getOrElse(PublishedInstructionFile::empty());

            $pieces = $this->withoutAgentEdits($pieces, $fileInUse);
        }

        $text = $this->composer->textOf($pieces);

        return AgentFile::of($path, $text, PublicationMode::Automatically);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesAfterUpdate(Actor $agent): Generator
    {
        $path = self::path();
        $fileInUse = $this->published->read($agent->actorId(), $path)->map(PublishedInstructionFile::fromText(...));

        foreach ($fileInUse as $inUse) {
            $pieces = self::withShippedPieces($inUse, $this->composer->readingOrderFor($agent));

            yield AgentFile::of($path, $this->composer->textOf($pieces), PublicationMode::Automatically);
        }
    }

    /**
     * Where the composed instruction file lies in the driver's home folder.
     */
    public static function path(): PublicationPath
    {
        return PublicationPath::of(PublicationRoot::DriverHome, self::FILE_NAME);
    }

    /**
     * The pieces of the version in use, with those the journal ships as they are now.
     *
     * @param  PublishedInstructionFile  $inUse
     * @param  list<Instruction>  $current
     * @return list<Instruction>
     */
    private static function withShippedPieces(PublishedInstructionFile $inUse, array $current): array
    {
        $given = [];
        $removed = array_diff_key($inUse->texts, array_flip(array_column($current, 'key')));

        foreach ($current as $piece) {
            if ($piece->isShipped()) {
                $given[] = $piece;

                continue;
            }

            foreach ($inUse->textOf($piece->key) as $text) {
                $given[] = $piece->withText($text);
            }
        }

        foreach ($removed as $key => $text) {
            $given[] = Instruction::ofUser($key, $text, None::create());
        }

        return $given;
    }

    /**
     * The pieces as the version in use has them where an agent changed or removed them last, and as they are elsewhere. A
     * piece an agent added stays out.
     *
     * @param  list<Instruction>  $pieces
     * @param  PublishedInstructionFile  $inUse
     * @return list<Instruction>
     */
    private function withoutAgentEdits(array $pieces, PublishedInstructionFile $inUse): array
    {
        $current = [];
        $byKey = [];

        foreach ($pieces as $piece) {
            $current[$piece->key] = new EditedText($piece->text, $piece->authorId);

            $byKey[$piece->key] = $piece;
        }

        $given = [];

        foreach ($this->agentEdits->textsGiven($current, $inUse->textOf(...)) as $key => $text) {
            $piece = $byKey[$key] ?? Instruction::ofUser($key, $text, None::create());

            $given[] = $piece->withText($text);
        }

        return $given;
    }
}
