<?php

declare(strict_types=1);

namespace Tests\Engine\Settings;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\InstallationName;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallationName::class)]
final class InstallationNameTest extends EngineTestCase
{
    #[TestWith(['Webshop', 'Webshop', true])]
    #[TestWith(["Web\e[31mshop\nteam", 'Web [31mshop team', true])]
    #[TestWith(['  ', InstallationName::UNNAMED, false])]
    #[TestWith(['Journal', 'Journal', false])]
    public function test_the_name_the_owner_chose_stands_on_one_line_without_what_a_terminal_acts_on(
        string $given,
        string $expected,
        bool $isGiven,
    ): void {
        $this->actor();

        $this->dispatch(new UpdateSettingCommand(InstallationName::SETTING, $given));

        $name = $this->app->make(InstallationName::class);

        $this->assertSame($expected, $name->value());
        $this->assertSame($isGiven, $name->isGiven());
    }

    public function test_without_a_choice_it_is_the_name_of_the_install(): void
    {
        config(['app.name' => 'Our journal']);

        $this->assertSame('Our journal', $this->app->make(InstallationName::class)->value());
    }

    #[TestWith(['"Webshop"', 'Webshop'])]
    #[TestWith(['""', 'Our journal'])]
    #[WritesRecords('a setting of an older version')]
    public function test_a_name_given_for_shared_chats_becomes_the_name_of_the_journal(
        string $stored,
        string $expected,
    ): void {
        config(['app.name' => 'Our journal']);

        DB::table('setting_values')->insert([
            'id' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
            'key' => 'journal_links.name',
            'value' => $stored,
        ]);

        $file = 'app/Engine/Settings/migrations/2027_01_26_150000_give_the_journal_one_name.php';
        $migration = require base_path($file);

        $migration->up();

        $this->assertSame($expected, $this->app->make(InstallationName::class)->value());
        $this->assertSame(0, DB::table('setting_values')->where('key', 'journal_links.name')->count());
    }
}
