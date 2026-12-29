<?php

declare(strict_types=1);

namespace Tests\PageActions;

use App\Engine\Domains\ShippedText;
use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Instructions\Commands\UpdateShippedInstruction\UpdateShippedInstructionCommand;
use Domain\Instructions\Data\UpdateShippedInstructionData;
use Domain\Instructions\Models\ShippedInstruction;
use Domain\Instructions\Shipping\ShippedInstructionWriter;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Jobs\WriteShippedProfiles;
use Domain\Profiles\Models\Profile;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes a shipped record a user changed and a newer version came for, so its page offers to take it or keep one's own.
 */
trait ShipsChangedRecords
{
    /**
     * The address of such a record of the sort the address names.
     */
    private function changedShippedAt(string $address): string
    {
        return match ($address) {
            'skills/{skill}' => route('skills.show', $this->changedSkill()),
            'profiles/{profile}' => route('profiles.show', $this->changedProfile()),
            default => route('instructions.built-in', $this->changedInstruction()),
        };
    }

    /**
     * The id of the journal's own skill, changed and then shipped anew.
     */
    private function changedSkill(): string
    {
        $this->app->make(ShippedSkillWriter::class)->write();

        $id = Skill::query()->shippedAs('journal')->sole()->id;
        $newer = CreateSkillData::new(name: 'Journal', description: 'Read first.', body: 'Newer.', isRequired: true);

        $this->dispatch(new UpdateSkillCommand($id, UpdateSkillData::new(body: 'Mine.')));
        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('journal', $newer)));

        return $id;
    }

    /**
     * The id of the reviewer, changed and then shipped anew.
     */
    private function changedProfile(): string
    {
        $this->app->call([new WriteShippedProfiles(), 'handle']);

        $id = Profile::query()->shippedAs('reviewer')->sole()->id;
        $provider = new ClaudeAccountProvider();
        $newer = CreateProfileData::new(name: 'Reviewer', driver: $provider, model: 'sonnet', brief: 'Newer.');

        $this->dispatch(new UpdateProfileCommand($id, UpdateProfileData::new(brief: 'Mine.')));
        $this->dispatch(new WriteShippedProfileCommand('reviewer', $newer));

        return $id;
    }

    /**
     * The key of the piece about access, changed and then marked as written over an older text.
     */
    #[WritesRecords('A newer text of a piece comes only with another version of the journal.')]
    private function changedInstruction(): string
    {
        $this->app->make(ShippedInstructionWriter::class)->write();

        $instruction = ShippedInstruction::query()->shippedAs('access')->sole();
        $data = UpdateShippedInstructionData::new('Mine.');

        $this->dispatch(new UpdateShippedInstructionCommand($instruction->id, $data));

        $older = ['text' => ShippedText::digestOf('Older.')];

        ShippedInstruction::query()->whereKey($instruction->id)->update(['shipped_digests' => $older]);

        return 'access';
    }
}
