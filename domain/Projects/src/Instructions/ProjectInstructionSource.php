<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Options\None;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use Override;

/**
 * The project's own instruction files that the agent's driver reads, each once and under its path, as they are in the
 * agent's folder; an agent without a project gets none.
 */
final readonly class ProjectInstructionSource implements InstructionSource
{
    public function __construct(
        private ActorDriverReader $drivers,
        private CheckoutFileReader $files,
        private ImportExpander $imports,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionsFor(Actor $actor): array
    {
        foreach ($this->drivers->containerProviderOf($actor) as $provider) {
            return $this->piecesOf($actor, $provider->files()->instructionFiles());
        }

        return [];
    }

    /**
     * The files of the format the folder holds, in their order; the first one alone when the driver reads only one.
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
                $pieces[] = new Instruction(
                    $path,
                    InstructionSection::File,
                    $this->imports->expand($actor, $format, $path, $text),
                    new None(),
                );
            }

            $isEnough = $pieces !== [] && ! $format->readsEveryFile;

            if ($isEnough) {
                return $pieces;
            }
        }

        return $pieces;
    }
}
