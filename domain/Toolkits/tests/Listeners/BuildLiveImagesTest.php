<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Listeners;

use App\Engine\Sessions\Events\DriverImagePublished;
use Domain\Toolkits\Jobs\RequestLiveImageBuilds;
use Domain\Toolkits\Listeners\BuildLiveImages;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BuildLiveImages::class)]
final class BuildLiveImagesTest extends EngineTestCase
{
    public function test_a_new_image_of_a_driver_leaves_the_builds_to_the_workers_for_images(): void
    {
        Queue::fake([RequestLiveImageBuilds::class]);

        Event::dispatch(new DriverImagePublished('image'));

        Queue::connection('images')->assertPushed(RequestLiveImageBuilds::class, 1);
    }
}
