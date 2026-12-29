<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Trial\DatabaseShape;
use App\Engine\Extensions\Trial\ShapeChange;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShapeChange::class)]
final class ShapeChangeTest extends EngineTestCase
{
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
    private function changeOf(\Closure $migrate): ShapeChange
    {
        $shape = new DatabaseShape();
        $before = $shape->of(DB::connection());

        $migrate();

        return new ShapeChange($before, $shape->of(DB::connection()), 'box-labels');
    }
}
