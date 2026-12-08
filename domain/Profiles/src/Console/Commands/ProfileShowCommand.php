<?php

declare(strict_types=1);

namespace Domain\Profiles\Console\Commands;

use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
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
        $profile = KeyedProfileResolver::withKey(StartProfileKey::fromString((string) $this->argument('key')))->resolve();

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

        if (! $this->hasKeys($keys)) {
            return 'none';
        }

        return implode(', ', $keys);
    }

    private function revision(Profile $profile): ProfileRevision
    {
        if ($this->option('revision') === null) {
            $profile->assertHasRevision();

            return $profile->currentRevision;
        }

        return $profile->revisions()->atRevision((int) $this->option('revision'))->firstOrFail();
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
        $accesses = $profile->skillAccessByKey();
        $this->line('Mandatory skills: '.$this->keysWith($accesses, SkillAccess::Mandatory));
        $this->line('Skills it does not get: '.$this->keysWith($accesses, SkillAccess::None));
    }

    /** @phpstan-assert-if-true !array{} $keys */
    private function hasKeys(mixed $keys): bool
    {
        return $keys !== [];
    }
}
