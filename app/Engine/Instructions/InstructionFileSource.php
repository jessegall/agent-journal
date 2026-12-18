<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Dto\PublishedInstructionFile;
use App\Engine\Options\None;
use App\Engine\Publishing\AgentEditReader;
use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\EditedText;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\PublishedFileReader;
use Generator;
use Override;

/**
 * Gives a container agent the journal's composed text as one AGENTS.md, which its program reads from its home file.
 */
final readonly class InstructionFileSource implements AgentFileSource
{
    /**
     * The file name.
     */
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
        $path = self::path();
        $pieces = $this->composer->readingOrderFor($request->actor);

        if ($request->isAutomatic()) {
            $textInUse = $this->published->read($request->actor->getKey(), $path);

            $fileInUse = $textInUse->map(PublishedInstructionFile::fromText(...))
                ->getOrElse(PublishedInstructionFile::empty());

            $pieces = $this->withoutAgentEdits($pieces, $fileInUse);
        }

        yield AgentFile::of($path, $this->composer->textOf($pieces), PublicationMode::Automatically);
    }

    /**
     * Where the composed instruction file lies in the program's home folder.
     */
    public static function path(): PublicationPath
    {
        return PublicationPath::of(PublicationRoot::ProgramHome, self::FILE_NAME);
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
            $current[$piece->key] = EditedText::from(['text' => $piece->text, 'authorId' => $piece->authorId]);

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
