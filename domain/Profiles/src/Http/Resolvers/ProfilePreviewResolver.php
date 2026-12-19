<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Http\Data\InstructionPreviewData;
use App\Http\Instructions\Contracts\InstructionPreviewReader;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * What an agent of the profile reads, or what its first agent would read.
 *
 * @implements PageResolver<InstructionPreviewData>
 */
final readonly class ProfilePreviewResolver implements PageResolver
{
    public function __construct(
        private ProfileRequest $request,
        private InstructionPreviewReader $previews,
        private InstructionComposer $composer,
        private CurrentActor $current,
    ) {}

    /**
     * The preview of one of the profile's agents; of the profile itself while it has none.
     */
    #[Override]
    public function resolve(): InstructionPreviewData
    {
        $profile = $this->request->record();

        foreach ($this->previews->previewAmong($profile->agentActorIds()) as $preview) {
            return $preview;
        }

        return InstructionPreviewData::ofPieces(__('profiles.preview.template'), $this->templatePiecesOf($profile));
    }

    /**
     * The pieces the profile leaves in, then its brief.
     *
     * @param  Profile  $profile
     * @return list<Instruction>
     */
    private function templatePiecesOf(Profile $profile): array
    {
        $pieces = [];

        foreach ($this->composer->templatePieces($this->current->actor()) as $piece) {
            if (! $profile->excludes($piece->key)) {
                $pieces[] = $piece;
            }
        }

        foreach (ProfileBriefSource::briefOf($profile->asResource()) as $brief) {
            $pieces[] = $brief;
        }

        return $pieces;
    }
}
