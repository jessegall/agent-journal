<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use Domain\Toolkits\Contracts;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\ImageFilters;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\ToolkitsApi;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitsApi::class)]
final class ToolkitsApiTest extends EngineTestCase
{
    use SeedsToolkitImages;

    public function test_the_images_are_found_by_id_and_by_name(): void
    {
        $this->actor();

        $web = $this->createImage('Web tools');
        $data = $this->createImage('Data tools');

        $toolkits = $this->domain(Contracts\ToolkitsApi::class);
        $found = $toolkits->findMany(ImageFilters::all()->limit(10));

        $this->assertSame(['Data tools', 'Web tools'], $found->pluck('name')->values()->all());
        $this->assertSame('Web tools', $toolkits->findOrFailById($web->id)->name);
        $this->assertTrue($toolkits->findById($data->id)->get()->status->is(ImageStatus::NotBuilt));
        $this->assertTrue($toolkits->findById('01aaaaaaaaaaaaaaaaaaaaaaaa')->isEmpty());
    }
}
