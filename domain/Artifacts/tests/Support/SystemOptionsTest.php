<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\SystemOptions;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemOptions::class)]
final class SystemOptionsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    #[WritesRecords('more design systems than one read gives, which takes too long to bring in one by one')]
    public function test_every_system_can_be_chosen_however_many_there_are(): void
    {
        $owner = $this->actingOwner();
        $first = Artifact::query()->findOrFail($this->systemOf($owner));
        $rows = [];

        foreach (range(1, 500) as $number) {
            $rows[] = [
                ...$first->getAttributes(),
                'id' => sprintf('%026d', $number),
                'number' => $first->number + $number,
                'title' => sprintf('System %03d', $number),
            ];
        }

        Artifact::query()->insert($rows);

        $options = $this->app->make(SystemOptions::class)->for($owner, 'None');

        $this->assertCount(502, $options);
        $this->assertSame(['None', 'Spoke', 'System 001'], array_column(array_slice($options, 0, 3), 'label'));
        $this->assertSame('System 500', $options[501]->label);
    }
}
