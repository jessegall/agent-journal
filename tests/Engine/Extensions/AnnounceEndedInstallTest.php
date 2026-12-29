<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Events\ExtensionInstallEnded;
use App\Engine\Extensions\Listeners\AnnounceEndedInstall;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Updates\Events\UpdateChanged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(AnnounceEndedInstall::class)]
final class AnnounceEndedInstallTest extends EngineTestCase
{
    use SeedsExtensions;
    use WritesUpdaterReports;

    #[TestWith(['updated', '', 1])]
    #[TestWith(['running', '', 0])]
    #[TestWith(['failed', "reason=build\n", 1])]
    #[TestWith(['failed', "reason=stopped\nback=yes\n", 0])]
    #[WritesRecords('the yes, which only the route with the password gives')]
    public function test_an_end_is_announced_once(string $result, string $more, int $times): void
    {
        $version = $this->keptVersion('box-labels');

        ExtensionVersion::query()->whereKey($version->id)->update(['approved_by_actor_id' => 'owner']);

        $id = Str::lower($version->id);

        $this->writeReport('status', "change=install\nid={$id}\nresult={$result}\nfinished=100\n{$more}");

        Event::fake([ExtensionInstallEnded::class]);

        event(new UpdateChanged());
        event(new UpdateChanged());

        Event::assertDispatchedTimes(ExtensionInstallEnded::class, $times);
    }
}
