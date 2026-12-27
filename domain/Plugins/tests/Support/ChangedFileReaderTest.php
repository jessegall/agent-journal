<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\ChangedFileReader;
use Domain\Projects\Contracts\WorkingProjectReader;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangedFileReader::class)]
final class ChangedFileReaderTest extends EngineTestCase
{
    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string CHECKOUT = '01JCHECKOUTAAAAAAAAAAAAAAA';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $changes = $this->createStub(DriverRunStore::class);
        $changes->method('changedPathsOf')->willReturn(['./a.php', 'a.php', 'src/b.php']);
        $changes->method('changedPathsSince')->willReturn([
            'here' => ['./a.php', 'src/b.php'],
            'also-here' => ['src/b.php'],
            'elsewhere' => ['c.php'],
        ]);
        $this->app->instance(DriverRunStore::class, $changes);

        $working = $this->createStub(WorkingProjectReader::class);
        $working->method('projectOf')->willReturn(new Some(self::PROJECT));
        $working->method('checkoutOf')->willReturnCallback(
            static fn (string $actorId): Option => new Some($actorId === 'elsewhere' ? 'another' : self::CHECKOUT),
        );
        $this->app->instance(WorkingProjectReader::class, $working);
    }

    #[WritesRecords('a check at work, which only its container reports')]
    public function test_the_files_changed_since_a_check_are_those_of_the_agents_in_its_folder(): void
    {
        $run = $this->runIn(new Some(self::CHECKOUT));

        $this->assertSame([], $this->reader()->changedSince($run));

        $run->forceFill(['started_at' => now()]);

        $this->assertSame(['a.php', 'src/b.php'], $this->reader()->changedSince($run));
        $this->assertSame([], $this->reader()->changedSince($this->runIn(new None())->forceFill(['started_at' => now()])));
    }

    public function test_the_files_of_an_agent_are_named_once_as_a_check_names_them(): void
    {
        $this->assertSame(['a.php', 'src/b.php'], $this->reader()->changedBy('here'));
    }

    /**
     * A check that reads the folder of the project, the linked one when there is no checkout.
     *
     * @param  Option<string>  $checkoutId
     */
    #[WritesRecords('a check at work, which only its container reports')]
    private function runIn(Option $checkoutId): PluginCheckRun
    {
        return new PluginCheckRun()->forceFill([
            'project_id' => self::PROJECT,
            'checkout_id' => $checkoutId,
        ]);
    }

    /**
     * @return ChangedFileReader
     */
    private function reader(): ChangedFileReader
    {
        return $this->app->make(ChangedFileReader::class);
    }
}
