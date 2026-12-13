<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Actors\ActorResolver;
use App\Http\Data\CreationOptionData;
use App\Http\Data\InstructionPreviewData;
use App\Http\Instructions\InstructionPreviewReader;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\AgentsApi;
use Domain\Instructions\Http\Requests\InstructionPreviewRequest;
use Override;
use PhpOption\Option;

/**
 * The preview of the agent the reload names, or of the first agent, with every agent to choose from.
 *
 * @implements PageResolver<InstructionPreviewData>
 */
final readonly class InstructionPreviewResolver implements PageResolver
{
    public function __construct(
        private InstructionPreviewRequest $request,
        private AgentsApi $agents,
        private ActorNameReader $names,
        private ActorResolver $actors,
        private InstructionPreviewReader $previews,
    ) {}

    /**
     * What the chosen agent reads.
     */
    #[Override]
    public function resolve(): InstructionPreviewData
    {
        $actorIds = $this->agents->actorIds();
        $names = $this->names->namesOf($actorIds);
        $chosenId = $this->request->agentId()->filter(static fn (string $id): bool => in_array($id, $actorIds, true));
        $firstId = Option::fromArraysValue($actorIds, 0);

        foreach ($chosenId->orElse($firstId) as $agentId) {
            $agent = $this->actors->actorOf($agentId);

            return $this->previews->previewOf($agent, $names[$agentId] ?? $agentId, self::choicesOf($actorIds, $names));
        }

        return InstructionPreviewData::withoutAgent();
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
}
