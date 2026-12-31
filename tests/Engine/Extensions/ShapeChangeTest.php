<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Trial\DatabaseShape;
use App\Engine\Extensions\Trial\ShapeChange;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ShapeChange::class)]
final class ShapeChangeTest extends EngineTestCase
{
    use MigratesFixtures;

    public function test_tables_of_its_own_with_a_rule_keys_and_an_index_are_allowed_and_listed(): void
    {
        $change = $this->changeOf(function (): void {
            Schema::create('box_labels', function (Blueprint $table): void {
                $table->id();

                $table->string('name')->unique();
            });

            DB::statement("alter table box_labels add constraint box_labels_named check (name <> '')");

            Schema::create('box_labels_prints', function (Blueprint $table): void {
                $table->id();

                $table->foreignId('label_id')->constrained('box_labels');
            });
        });

        $this->assertSame([], $change->refusals());
        $this->assertSame(['box_labels', 'box_labels_prints'], $change->tables());
        $this->assertContains('box_labels_id_seq', $change->sequences());
    }

    public function test_its_own_columns_and_tables_may_change_name_or_go(): void
    {
        Schema::create('box_labels', static function (Blueprint $table): void {
            $table->id();
            $table->string('other_id')->index();
        });
        Schema::create('box_labels_old', static function (Blueprint $table): void {
            $table->id();
        });

        $change = $this->changeOf(static function (): void {
            DB::statement('alter table box_labels rename column other_id to disputed_id');
            DB::statement('drop table box_labels_old');
        });

        $this->assertSame([], $change->refusals());
        $this->assertSame(['box_labels_old', 'box_labels_old_id_seq'], $change->gone());
    }

    #[TestWith(['second', true])]
    #[TestWith(['failing', false])]
    public function test_a_second_version_of_the_example_extension_keeps_to_its_own(string $folder, bool $fits): void
    {
        $this->migrateFixtures(base_path('tests/Fixtures/Packages/test-extension/database/migrations'));

        $change = $this->changeOf(
            fn () => $this->migrateFixtures(base_path("tests/Fixtures/ExtensionUpdates/{$folder}")),
            'test-extension',
        );

        $this->assertSame($fits, $change->refusals() === []);
    }

    /**
     * @return array<string, array{list<string>}>
     */
    public static function changesElsewhere(): array
    {
        $function = 'create function spy() returns trigger language plpgsql as $$ begin return new; end $$';

        return [
            'a column on a table of the journal' => [['alter table users add column spy text']],
            'a trigger on a table of the journal' => [[
                $function,
                'create trigger spy after insert on users'
                    .' for each row execute function spy()',
            ]],
            'a function' => [['create function box_labels_f() returns int language sql as $$ select 1 $$']],
            'a view' => [['create view box_labels_v as select id from users']],
            'a default on a table of the journal' => [["alter table users alter column first_name set default 'x'"]],
            'a table with another name' => [['create table other (id int)']],
            'a key to a table of the journal' => [['create table box_labels (user_id char(26) references users (id))']],
            'a right given to all' => [['grant select on users to public']],
            'a table that is gone' => [['drop table extension_versions']],
            'a column of the journal that changes its name' => [['alter table users rename column first_name to given_name']],
            'a database user' => [['create role box_labels_spy']],
            'a table that is part of one of the journal' => [['create table box_labels () inherits (users)']],
        ];
    }

    /**
     * @param  list<string>  $statements
     */
    #[DataProvider('changesElsewhere')]
    public function test_a_change_outside_its_own_is_refused(array $statements): void
    {
        $change = $this->changeOf(static function () use ($statements): void {
            foreach ($statements as $statement) {
                DB::statement($statement);
            }
        });

        $this->assertNotSame([], $change->refusals());
    }

    /**
     * @return ShapeChange
     */
    private function changeOf(\Closure $migrate, string $key = 'box-labels'): ShapeChange
    {
        $shape = new DatabaseShape();
        $before = $shape->of(DB::connection());

        $migrate();

        return new ShapeChange($before, $shape->of(DB::connection()), $key);
    }
}
