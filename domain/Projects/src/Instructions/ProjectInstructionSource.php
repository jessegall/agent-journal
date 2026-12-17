<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\ActorProgramReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use Override;
use PhpOption\None;

/**
 * The project's own instruction files that the agent's program reads, each once and under its path, as they are in the
 * agent's folder; an agent without a project gets none.
 */
final readonly class ProjectInstructionSource implements InstructionSource
{
    public function __construct(
        private ActorProgramReader $programs,
        private CheckoutFileReader $files,
        private ImportExpander $imports,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        foreach ($this->programs->containerProviderOf($actor) as $provider) {
            return $this->piecesOf($actor, $provider->instructionFiles());
        }

        return [];
    }

    /**
     * The files of the format the folder holds, in their order; the first one alone when the program reads only one.
     *
     * @param  Actor  $actor
     * @param  InstructionFileFormat  $format
     * @return list<Instruction>
     */
    private function piecesOf(Actor $actor, InstructionFileFormat $format): array
    {
        $pieces = [];

        foreach ($format->files as $path) {
            foreach ($this->files->read($actor, $path) as $text) {
                $pieces[] = Instruction::from([
                    'key' => $path,
                    'section' => InstructionSection::Project,
                    'text' => $this->imports->expand($actor, $format, $path, $text),
                    'authorId' => None::create(),
                ]);
            }

            $isEnough = $pieces !== [] && ! $format->readsEveryFile;

            if ($isEnough) {
                return $pieces;
            }
        }

        return $pieces;
    }
}
