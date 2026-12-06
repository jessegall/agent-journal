<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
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
        $profiles = array_values(ProfileResolver::listed(self::RECORDS)->many()->resolve()->all());

        $records = array_map(
            fn (Profile $profile) => [
                $profile->key,
                $profile->label,
                $profile->isRetired() ? 'retired' : 'current',
            ],
            $profiles,
        );

        $this->table(
            ['Key', 'Label', 'State'],
            $records,
        );

        return self::SUCCESS;
    }
}
