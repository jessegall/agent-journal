<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\NewVersionLook;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Looks for a newer version of the one installed extension that has waited longest, when one is due.
 */
#[RunEvery(30)]
#[Queue('long'), Connection('long')]
final class LookForDueVersion implements ShouldQueue
{
    use Queueable;

    private const int HOURS_BETWEEN_LOOKS = 6;

    /**
     * Asks one repository; none while this journal cannot update extensions.
     */
    public function handle(ExtensionInstallSupport $support, ExtensionList $list, NewVersionLook $look): void
    {
        $packages = array_column($list->installed(), 'package');

        if ($packages === [] || $support->unsupportedReason()->isDefined()) {
            return;
        }

        $before = CarbonImmutable::now()->subHours(self::HOURS_BETWEEN_LOOKS);

        foreach (Extension::query()->dueForLook($packages, $before)->option() as $extension) {
            $look->look($extension, false);
        }
    }
}
