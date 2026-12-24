<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Records\RecordReference;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Profiles\Commands\DenyAddressRequest\DenyAddressRequestCommand;
use Domain\Profiles\Listeners\UndockAddressRequest;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(UndockAddressRequest::class)]
final class UndockAddressRequestTest extends EngineTestCase
{
    use SeedsAddressRequests;

    public function test_a_decided_request_leaves_the_dock(): void
    {
        Queue::fake([StartWithNotice::class]);

        $request = $this->requestedServer();

        $this->dispatch(new DenyAddressRequestCommand($request->id));

        $this->assertSame(0, DockItem::query()->openOfRecord(RecordReference::of($request))->count());
    }
}
