<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ModelWrite;
use Tests\Architecture\Support\ModelWriteRule;
use Tests\Architecture\Support\ModelWriteScan;
use Tests\Support\JudgesFixtureFiles;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A model method writes only its own row: every write of a model, its traits and methods outside that row
 * is either on the frozen list of its area, tests/Architecture/FrozenModelWrites, or the test fails; a listed method
 * that writes only its own row fails it too, so the lists only shrink.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every model file of app and the domains.')]
final class ModelSameRecordTest extends TestCase
{
    private const string HOW_TO_FIX = "A model method writes only its own row; raise a fact for the rest (%s):\n";

    /**
     * The guideline a failure points to.
     */
    private const string GUIDELINE = '.ai/guidelines/models-raise-their-events.md';

    use JudgesFixtureFiles;

    private const string FIXTURES = 'tests/Fixtures/ModelWrites';

    private const string RAW_FIXTURES = 'tests/Fixtures/Boundary/RawRows';

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function fixtures(): iterable
    {
        yield 'own row, alias, constructor insert and own methods' => [self::FIXTURES.'/Models/SelfRecordWriter.php', []];

        yield 'every foreign form' => [self::RAW_FIXTURES.'/ForeignWriter.php', [
            '31 ForeignWriter::renameOldest writes another row of its class: $oldest->save()',
            '36 ForeignWriter::closeChildren writes through a relation: $this->children()->update([\'closed\' => true])',
            '44 ForeignWriter::tag writes through a relation: $this->tags()->attach($ids)',
            '49 ForeignWriter::forgetClosed writes rows by query: self::query()->where(\'closed\', true)->delete()',
            '54 ForeignWriter::logDirectly writes the database directly: \Illuminate\Support\Facades\DB::table(\'logs\')',
            '59 ForeignWriter::addChild writes a row of SelfRecordWriter: \Tests\Fixtures\ModelWrites\Models\SelfRecordWriter::create(\'child\')',
            '64 ForeignWriter::announce takes a writing service from the container: \Illuminate\Container\Container::getInstance()->make(\Illuminate\Contracts\Events\Dispatcher::class)',
            '69 ForeignWriter::announceByMethod dispatches: event(new \Tests\Fixtures\ModelWrites\Models\ForeignWriterChanged())',
            '74 ForeignWriter::callByName calls a method by a dynamic name: $this->{$method}()',
            '100 ForeignWriter::runExport starts a process: new \Symfony\Component\Process\Process([\'true\'])',
        ]];

        yield 'a trait body' => [self::FIXTURES.'/Models/Concerns/PrunesEveryRecord.php', [
            '14 PrunesEveryRecord::pruneEveryRecord writes rows by query: self::query()->delete()',
        ]];

        yield 'the shape of SignInAttempt::finish' => [self::FIXTURES.'/Models/Accounts/SignInAttempt.php', [
            '23 SignInAttempt::finish calls Account::endSignInAgain, which writes: \Tests\Fixtures\ModelWrites\Models\Accounts\Account::lockedForJournal($this->account_id)->endSignInAgain($this)',
        ]];
    }

    public function test_every_model_writes_only_its_record_or_waits_on_its_frozen_list(): void
    {
        $found = ModelWriteRule::across(base_path());

        $this->assertSame(
            $found->frozenMethods(),
            $found->methods(),
            sprintf(self::HOW_TO_FIX, self::GUIDELINE).$found->report(),
        );
    }

    public function test_an_event_recording_model_can_not_write_where_the_capture_cannot_see(): void
    {
        $file = ParsedFile::fromPath(base_path(self::FIXTURES.'/Recording/RecordingWriter.php'));
        $writes = [];

        foreach (ModelWriteScan::of($file)[0]['methods'] as $method) {
            foreach ($method['writes'] as $write) {
                $writes[] = [$write['line'], $method['name']];
            }
        }

        $this->assertSame([
            [29, 'renameQuietly'],
            [34, 'countVisit'],
            [39, 'insertOnce'],
        ], $writes);
    }

    /**
     * @return list<string>
     */
    private function violationLines(string $fixture): array
    {
        $folders = [base_path(self::FIXTURES.'/Models'), base_path(self::RAW_FIXTURES)];
        $found = ModelWriteRule::in(base_path(), $folders)->writes();
        $inFixture = array_filter($found, fn (ModelWrite $write) => $write->path === $fixture);

        return array_values(array_map(
            fn (ModelWrite $write) => "{$write->line} {$write->key()} {$write->form}: {$write->evidence}",
            $inFixture,
        ));
    }
}
