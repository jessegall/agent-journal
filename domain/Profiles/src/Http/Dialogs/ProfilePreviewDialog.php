<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Dialogs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Http\Data\InstructionPreviewData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Instructions\Contracts\InstructionPreviewReader;
use App\Http\Requests\DialogRequest;
use Domain\Profiles\Instructions\ProfileBriefSource;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * What an agent of the profile reads, or what its first agent would read.
 */
final readonly class ProfilePreviewDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private InstructionPreviewReader $previews,
        private InstructionComposer $composer,
        private CurrentActor $current,
    ) {}

    /**
     * The preview of one of the profile's agents; of the profile itself while it has none.
     */
    #[Override]
    public function content(): InstructionPreviewData
    {
        $profile = Profile::query()->findOrFail($this->request->recordId());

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
