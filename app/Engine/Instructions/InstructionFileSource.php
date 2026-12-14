<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Publishing\Contracts\AgentFileSource;
use App\Engine\Publishing\Dtos\AgentFile;
use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use Override;

/**
 * Gives a container agent the journal's composed text as one AGENTS.md, which its program reads from its home file.
 */
final readonly class InstructionFileSource implements AgentFileSource
{
    private const string FILE_NAME = 'AGENTS.md';

    public function __construct(private InstructionComposer $composer) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filesFor(PublicationRequest $request): iterable
    {
        $path = PublicationPath::of(PublicationRoot::ProgramHome, self::FILE_NAME);

        yield AgentFile::of($path, $this->composer->textFor($request->actor), PublicationMode::Automatically);
    }
}
