<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\InstructionComposer;
use App\Http\Data\RecordReaderData;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Instructions\Data\ShippedInstructionsReaderData;
use Domain\Instructions\Http\Layouts\InstructionsPageLayout;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of pieces of instructions, beside the pieces the journal and its domains ship, each with how many agents read
 * it.
 */
#[TypeScript]
#[Route('/instructions', 'instructions.index')]
final class InstructionsIndexPage extends InstructionsPageLayout
{
    #[Hidden, FromContainer(InstructionComposer::class)]
    public InstructionComposer $composer;

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(ActorsApi::class)]
    public ActorsApi $actors;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * The pieces the journal and its domains ship, read only, beside the list.
     */
    #[Computed]
    public ClosureLazy|RecordReaderData $reader {
        get => Lazy::closure($this->shippedReader(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::recordReader();
    }

    /**
     * The reader of the shipped pieces, each with how many agents read it.
     */
    private function shippedReader(): RecordReaderData
    {
        $pieces = $this->composer->shippedPieces($this->current->actor());
        $keysOfAgents = $this->keysOfAgents();
        $reach = [];

        foreach ($pieces as $piece) {
            $reach[$piece->key] = count(array_filter($keysOfAgents, static fn (array $keys): bool => in_array($piece->key, $keys, true)));
        }

        return ShippedInstructionsReaderData::of($pieces, $reach);
    }

    /**
     * The keys of the pieces each agent reads.
     *
     * @return list<list<string>>
     */
    private function keysOfAgents(): array
    {
        $keys = [];

        foreach ($this->agents->actorIds() as $actorId) {
            $keys[] = $this->composer->keysFor($this->actors->findOrFail($actorId));
        }

        return $keys;
    }
}
