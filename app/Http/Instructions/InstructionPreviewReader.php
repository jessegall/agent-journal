<?php

declare(strict_types=1);

namespace App\Http\Instructions;

use App\Engine\Actors\ActorProgramReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\InstructionComposer;
use App\Http\Data\CreationOptionData;
use App\Http\Data\InstructionPreviewData;
use App\Http\Data\InstructionPreviewPieceData;
use App\Http\Pages\Contracts\InstructionPreviewAddition;
use App\Http\Pages\Contracts\InstructionPreviewAdditionProvider;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Number;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The preview of exactly what an agent reads, from the same composer its turns read; it changes and saves nothing.
 */
final readonly class InstructionPreviewReader
{
    private const int SHORTEN_COUNT = 3;

    public function __construct(
        private InstructionComposer $composer,
        private ActorProgramReader $programs,
        private DomainRegistry $domains,
        private Container $container,
    ) {}

    /**
     * What the agent reads, shown with its access, among the agents to choose from.
     *
     * @param  Actor  $agent
     * @param  string  $agentName
     * @param  list<CreationOptionData>  $agents
     * @return InstructionPreviewData
     */
    public function previewOf(Actor $agent, string $agentName, array $agents): InstructionPreviewData
    {
        $pieces = $this->composer->readingOrderFor($agent);
        $sizes = array_map(static fn (Instruction $piece): int => strlen($piece->text), $pieces);
        $bytes = array_sum($sizes);

        $preview = InstructionPreviewData::from([
            'agents' => $agents,
            'agentId' => new Some($agent->getKey()),
            'access' => __('core.instructions.preview.access', ['name' => $agentName]),
            'pieces' => InstructionPreviewPieceData::collect($pieces),
            'size' => Number::fileSize($bytes),
            'tooLongNote' => $this->tooLongNoteOf($agent, $pieces, $bytes),
        ]);

        return $this->withAdditionsTo($preview, $agent);
    }

    /**
     * The preview with what every enabled domain adds to it.
     */
    private function withAdditionsTo(InstructionPreviewData $preview, Actor $agent): InstructionPreviewData
    {
        $classes = $this->domains->classesOf(
            InstructionPreviewAdditionProvider::class,
            static fn (InstructionPreviewAdditionProvider $domain): array => $domain->instructionPreviewAdditions(),
        );

        $added = $preview;

        foreach ($classes as $class) {
            /**
             * @var InstructionPreviewAddition $addition
             */
            $addition = $this->container->make($class);
            $added = $addition->addTo($added, $agent);
        }

        return $added;
    }

    /**
     * Which pieces to shorten, the largest first, when the text is longer than the agent's program reads; none when it
     * fits or the program reads it whole.
     *
     * @param  Actor  $agent
     * @param  list<Instruction>  $pieces
     * @param  int  $bytes
     * @return Option<string>
     */
    private function tooLongNoteOf(Actor $agent, array $pieces, int $bytes): Option
    {
        $limit = $this->programs->providerOf($agent)->flatMap(self::byteLimitOf(...));
        $overLimit = $limit->filter(static fn (int $maxBytes): bool => $bytes > $maxBytes);

        return $overLimit->map(static fn (int $maxBytes): string => __('core.instructions.preview.too_long', [
            'limit' => Number::fileSize($maxBytes),
            'pieces' => implode(', ', self::largestLabelsOf($pieces)),
        ]));
    }

    /**
     * What the largest pieces are called, the largest first.
     *
     * @param  list<Instruction>  $pieces
     * @return list<string>
     */
    private static function largestLabelsOf(array $pieces): array
    {
        usort($pieces, self::largerFirst(...));

        $largest = array_slice($pieces, 0, self::SHORTEN_COUNT);

        return array_map(static fn (Instruction $piece): string => $piece->label(), $largest);
    }

    /**
     * How many bytes of instructions the provider's program reads; none when it reads them whole.
     *
     * @param  AccountProvider  $provider
     * @return Option<int>
     */
    private static function byteLimitOf(AccountProvider $provider): Option
    {
        return $provider->instructionFiles()->maxBytes;
    }

    /**
     * Orders two pieces by their size, the larger first.
     */
    private static function largerFirst(Instruction $first, Instruction $second): int
    {
        return strlen($second->text) <=> strlen($first->text);
    }
}
