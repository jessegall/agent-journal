<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\Exceptions\TooManyRecords;
use App\Engine\Domains\QueryLimit;
use App\Engine\Health\Models\HealthPoint;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\SettingDeclarationRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(QueryLimit::class)]
final class QueryLimitTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_a_query_with_as_many_records_as_allowed_passes_and_one_more_fails(): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $this->assertCount(QueryLimit::RECORD_LIMIT, $this->records(QueryLimit::RECORD_LIMIT));

        $this->expectException(TooManyRecords::class);

        $this->records(QueryLimit::RECORD_LIMIT + 1);
    }

    public function test_a_large_result_passes_while_the_switch_is_off_and_is_logged_once(): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, false));

        Log::shouldReceive('warning')->once();
        $this->app->forgetInstance(QueryLimit::class);

        $this->assertCount(QueryLimit::RECORD_LIMIT + 1, $this->records(QueryLimit::RECORD_LIMIT + 1));
        $this->assertCount(QueryLimit::RECORD_LIMIT + 1, $this->records(QueryLimit::RECORD_LIMIT + 1));
    }

    #[WritesRecords('More migrations than ran here, as the journal has after some months.')]
    public function test_the_list_of_migrations_that_ran_is_left_alone(): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $names = array_map(
            static fn (int $number): array => [
                'migration' => "made_up_{$number}",
                'batch' => 1,
            ],
            range(1, QueryLimit::RECORD_LIMIT + 1),
        );

        DB::table('migrations')->insert($names);

        $this->assertGreaterThan(QueryLimit::RECORD_LIMIT, count($this->app->make('migration.repository')->getRan()));
    }

    public function test_a_query_read_in_parts_gives_every_record_and_stays_under_the_limit(): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $count = QueryLimit::RECORD_LIMIT + 1;
        $numbers = DB::table(DB::raw("generate_series(1, {$count}) as id"))->select('id');

        $records = HealthPoint::query()->withoutGlobalScopes()->fromSub($numbers, 'health_points')->orderBy('id')->inParts();

        $this->assertSame(range(1, $count), $records->pluck('id')->map(intval(...))->all());
    }

    public function test_records_read_by_their_id_come_in_that_order_and_a_few_of_them_are_asked_without_an_order(): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        foreach ([3, QueryLimit::RECORD_LIMIT, QueryLimit::RECORD_LIMIT + 1] as $count) {
            $numbers = DB::table(DB::raw("generate_series({$count}, 1, -1) as id"))->select('id');
            $query = HealthPoint::query()->withoutGlobalScopes()->fromSub($numbers, 'health_points');

            $this->assertSame(range(1, $count), $query->inPartsById()->pluck('id')->map(intval(...))->all());
        }

        $queries = $this->questionsOf(static fn () => HealthPoint::query()->inPartsById()->all());

        $this->assertCount(1, $queries);
        $this->assertStringNotContainsString('order by', $queries[0]);
    }

    public function test_the_ids_of_more_records_than_one_query_gives_come_in_their_order_each_once(): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $count = QueryLimit::RECORD_LIMIT * 2 + 1;
        $numbers = DB::table(DB::raw("generate_series(1, {$count}) as id"))->selectRaw('id, id / 10 as place');
        $query = HealthPoint::query()->withoutGlobalScopes()->fromSub($numbers, 'health_points');

        $this->assertCount($count, array_unique($query->clone()->orderBy('place')->textsOf('id')));
        $this->assertCount($count, $query->clone()->orderBy('place')->valuesByKey('id'));
        $this->assertSame(array_map(strval(...), range($count, 1)), $query->clone()->orderByDesc('id')->textsOf('id'));
        $this->assertCount(3, $query->clone()->limit(3)->textsOf('id'));
    }

    public function test_the_switch_is_on_by_default_only_while_developing_and_in_tests(): void
    {
        $this->assertFalse($this->defaultIn('production'));
        $this->assertTrue($this->defaultIn('local'));
        $this->assertTrue($this->defaultIn('testing'));
    }

    /**
     * As many records as asked for, read with one query.
     *
     * @param  int  $count
     * @return list<object>
     */
    private function records(int $count): array
    {
        return DB::select('select * from generate_series(1, ?)', [$count]);
    }

    /**
     * The default of the switch in the environment.
     */
    private function defaultIn(string $environment): bool
    {
        config(['app.env' => $environment]);

        $this->app->forgetScopedInstances();

        return $this->app->make(SettingDeclarationRegistry::class)->find(QueryLimit::SWITCH)->get()->default;
    }
}
