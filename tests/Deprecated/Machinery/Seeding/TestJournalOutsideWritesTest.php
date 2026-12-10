<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Bus\Exceptions\RaisedOutsideUnit;
use App\Deprecated\Projects\Models\Project;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * A test seeds rows outside a command, while every way into the app refuses such a write as the running app does:
 * a request and an artisan command.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalOutsideWritesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_test_itself_seeds_a_record_outside_a_command(): void
    {
        $this->journal->project('Alpha');

        $this->assertSame(['Alpha'], Project::query()->where('key', 'alpha')->pluck('label')->all());
    }

    public function test_an_artisan_command_refuses_a_write_outside_a_command(): void
    {
        $journal = $this->journal;
        Artisan::command('test:seed-outside', fn () => $journal->project('Beta'));

        $this->expectExceptionObject(RaisedOutsideUnit::for(Project::class));

        $this->artisan('test:seed-outside')->run();
    }

    public function test_a_request_refuses_a_write_outside_a_command(): void
    {
        $journal = $this->journal;
        Route::get('test-seed-outside', function () use ($journal): void {
            $journal->project('Gamma');
        });
        $this->withoutExceptionHandling();

        $this->expectExceptionObject(RaisedOutsideUnit::for(Project::class));

        $this->get('test-seed-outside');
    }

    public function test_the_test_seeds_again_once_the_refused_entry_ended(): void
    {
        $journal = $this->journal;
        Artisan::command('test:seed-outside', fn () => $journal->project('Delta'));

        $this->assertThrows(fn () => $this->artisan('test:seed-outside')->run(), RaisedOutsideUnit::class);
        $this->journal->project('Epsilon');

        $this->assertSame(['Epsilon'], Project::query()->where('key', 'epsilon')->pluck('label')->all());
    }
}
