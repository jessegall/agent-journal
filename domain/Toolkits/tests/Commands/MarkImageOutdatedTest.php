<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\MarkImageOutdated\MarkImageOutdatedCommand;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkImageOutdatedCommand::class)]
final class MarkImageOutdatedTest extends EngineTestCase
{
    use SeedsToolkitImages;

    public function test_a_ready_image_says_it_failed_and_one_never_built_stays_as_it_is(): void
    {
        $this->actor();

        $ready = $this->createBuiltImage('Search');
        $new = $this->createImage('Data');

        $this->dispatch(new MarkImageOutdatedCommand($ready->id));
        $this->dispatch(new MarkImageOutdatedCommand($new->id));

        $this->assertTrue($this->storedImageOf($ready->id)->status->is(ImageStatus::Failed));
        $this->assertTrue($this->storedImageOf($new->id)->status->is(ImageStatus::NotBuilt));
    }
}
