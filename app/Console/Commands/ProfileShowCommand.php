<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Skills\ProfileSkillResolver;
use App\Skills\Enums\SkillAccess;
use Illuminate\Console\Command;

/**
 * Shows one revision of a profile, the current one unless another is named: type, model, skill lists and instructions.
 */
final class ProfileShowCommand extends Command
{
    protected $signature = 'profile:show {key : The stable key of the profile} {--revision= : An earlier revision number}';

    protected $description = 'Show a profile revision';

    public function handle(): int
    {
        $profile = ProfileResolver::byKey(ProfileKey::fromString((string) $this->argument('key')))->one()->resolve();

        $revision = $this->revision($profile);

        $this->printDetails($profile, $revision);
        $this->printSkills($profile);

        $this->line('Instructions:');
        $this->line($revision->instructions);

        return self::SUCCESS;
    }

    /**
     * The skills the profile has with this access, or none.
     *
     * @param  array<string, SkillAccess>  $accesses
     */
    private function keysWith(array $accesses, SkillAccess $access): string
    {
        $keys = array_keys(array_filter($accesses, fn (SkillAccess $each) => $each === $access));

        if ($keys === []) {
            return 'none';
        }

        return implode(', ', $keys);
    }

    private function revision(Profile $profile): ProfileRevision
    {
        if ($this->option('revision') === null) {
            return ProfileRevisionResolver::currentFor($profile)->one()->resolve();
        }

        return ProfileRevisionResolver::numbered(
            $profile,
            (int) $this->option('revision'),
        )->resolve();
    }

    private function printDetails(Profile $profile, ProfileRevision $revision): void
    {
        $this->line("Profile {$profile->key}: {$profile->label}".($profile->isRetired() ? ' (retired)' : ''));
        $this->line("Revision: {$revision->revision}");
        $this->line("Starts from: {$revision->base->label}");
        $this->line("Model: {$revision->preferred_tier->label()}");
    }

    private function printSkills(Profile $profile): void
    {
        $accesses = ProfileSkillResolver::accessesFor($profile->id)->resolve();
        $this->line('Mandatory skills: '.$this->keysWith($accesses, SkillAccess::Mandatory));
        $this->line('Skills it does not get: '.$this->keysWith($accesses, SkillAccess::None));
    }
}
