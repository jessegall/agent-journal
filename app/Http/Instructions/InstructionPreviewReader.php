<?php

declare(strict_types=1);

namespace App\Http\Instructions;

use App\Engine\Actors\ActorProgramReader;
use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Options\Option;
use App\Http\Data\CreationOptionData;
use App\Http\Data\InstructionPreviewData;
use App\Http\Pages\Contracts\InstructionPreviewExtension;
use App\Http\Pages\Contracts\InstructionPreviewExtensionProvider;
use App\Http\Requests\InstructionPreviewRequest;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Number;

/**
 * The preview of exactly what an agent reads, from the same composer its turns read; it changes and saves nothing.
 */
final readonly class InstructionPreviewReader
{
    /**
     * The shorten count.
     */
    private const int SHORTEN_COUNT = 3;

    public function __construct(
        private InstructionComposer $composer,
        private ActorProgramReader $programs,
        private DomainRegistry $domains,
        private Container $container,
        private InstructionPreviewRequest $request,
        private ActorNameReader $names,
        private ActorResolver $actors,
    ) {}

    /**
     * What the agent the reload names reads, or the first of them, among the agents to choose from; none without agents.
     *
     * @param  list<string>  $actorIds
     * @return Option<InstructionPreviewData>
     */
    public function previewAmong(array $actorIds): Option
    {
        $chosenId = $this->chosenAmong($actorIds);

        return $chosenId->map(fn (string $id): InstructionPreviewData => $this->previewOf($id, $actorIds));
    }

    /**
     * The agent the reload names when it is one of the agents, or else the first of them.
     *
     * @param  list<string>  $actorIds
     * @return Option<string>
     */
    private function chosenAmong(array $actorIds): Option
    {
        $namedId = $this->request->agentId()->filter(static fn (string $id): bool => in_array($id, $actorIds, true));
        $firstId = Option::fromArraysValue($actorIds, 0);

        return $namedId->orElse($firstId);
    }

    /**
     * What the agent reads, shown with its access, among the agents to choose from.
     *
     * @param  string  $agentId
     * @param  list<string>  $actorIds
     * @return InstructionPreviewData
     */
    private function previewOf(string $agentId, array $actorIds): InstructionPreviewData
    {
        $agent = $this->actors->actorOf($agentId);
        $names = $this->names->namesOf($actorIds);
        $pieces = $this->composer->readingOrderFor($agent);

        $access = __('core.instructions.preview.access', ['name' => $names[$agentId] ?? $agentId]);
        $agents = self::choicesOf($actorIds, $names);
        $tooLongNote = $this->tooLongNoteOf($agent, $pieces);

        $preview = InstructionPreviewData::ofPieces($access, $pieces)->withAgent($agentId, $agents, $tooLongNote);

        return $this->withExtensionsTo($preview, $agent);
    }

    /**
     * Every agent to choose from, by its name.
     *
     * @param  list<string>  $actorIds
     * @param  array<string, string>  $names
     * @return list<CreationOptionData>
     */
    private static function choicesOf(array $actorIds, array $names): array
    {
        $choices = [];

        foreach ($actorIds as $actorId) {
            $choices[] = CreationOptionData::from(['value' => $actorId, 'label' => $names[$actorId] ?? $actorId]);
        }

        return $choices;
    }

    /**
     * The preview with what every enabled domain adds to it.
     */
    private function withExtensionsTo(InstructionPreviewData $preview, Actor $agent): InstructionPreviewData
    {
        $classes = $this->domains->classesOf(
            InstructionPreviewExtensionProvider::class,
            static fn (InstructionPreviewExtensionProvider $domain): array => $domain->instructionPreviewExtensions(),
        );

        $added = $preview;

        foreach ($classes as $class) {
            /**
             * @var InstructionPreviewExtension $extension
             */
            $extension = $this->container->make($class);
            $added = $extension->addTo($added, $agent);
        }

        return $added;
    }

    /**
     * Which pieces to shorten, the largest first, when the text is longer than the agent's program reads; none when it
     * fits or the program reads it whole.
     *
     * @param  Actor  $agent
     * @param  list<Instruction>  $pieces
     * @return Option<string>
     */
    private function tooLongNoteOf(Actor $agent, array $pieces): Option
    {
        $bytes = Instruction::bytesOf($pieces);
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
