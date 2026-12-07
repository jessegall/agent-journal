<?php

declare(strict_types=1);

namespace Domain\Profiles\Console\Commands;

use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Illuminate\Console\Command;

/**
 * Lists the installation's profiles by key: label, current revision and whether new starts may still choose it.
 */
final class ProfileListCommand extends Command
{
    private const int RECORDS = 100;

    protected $signature = 'profile:list';

    protected $description = 'List the profiles by key';

    public function handle(): int
    {
        $profiles = ProfileResolver::listed(self::RECORDS)->many()->resolve()->values();

        $records = $profiles->map(
            fn (Profile $profile) => [
                $profile->key,
                $profile->label,
                $profile->isRetired() ? 'retired' : 'current',
            ]
        )->all();

        $this->table(
            ['Key', 'Label', 'State'],
            $records,
        );

        return self::SUCCESS;
    }
}
