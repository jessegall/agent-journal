<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\System;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Still\CssTokenizer;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\System\RulesText;
use Domain\Artifacts\System\SystemIntake;
use Domain\Artifacts\System\SystemLine;
use Domain\Artifacts\System\SystemTokens;
use Domain\Artifacts\System\SystemZip;
use Domain\Artifacts\Tests\Support\MakesSystemZips;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use ZipArchive;

#[TestSubject(SystemZip::class)]
final class SystemZipTest extends EngineTestCase
{
    use MakesSystemZips;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_a_whole_system_is_held_without_its_script_and_without_the_folder_around_it(): void
    {
        $wrapped = [];

        foreach ($this->systemFiles() as $name => $content) {
            $wrapped["spoke/{$name}"] = $content;
        }

        $intake = $this->read($this->zipOf($wrapped));

        $this->assertSame([], $intake->faults);
        $this->assertSame('Spoke', $intake->name->getOrElse(''));
        $this->assertSame(['components/bundle.js'], array_column($intake->leftOut, 'detail'));
        $this->assertEqualsCanonicalizing(
            array_values(array_diff(array_keys($this->systemFiles()), ['components/bundle.js'])),
            array_column($intake->files, 'path'),
        );
    }

    /**
     * @param  string  $name
     * @param  string  $key
     * @return void
     */
    #[DataProvider('badNames')]
    public function test_a_file_that_may_not_be_in_it_is_named_and_nothing_stays(string $name, string $key): void
    {
        $intake = $this->read($this->zipOf([...$this->systemFiles(), $name => "PK\x03\x04 packed"]));

        $this->assertRefused($intake, $key);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function badNames(): array
    {
        return [
            'leads out' => ['components/Button/../../../base.css', 'leads_outside'],
            'absolute' => ['/etc/base.css', 'leads_outside'],
            'same name without capitals' => ['readme.md', 'same_name'],
            'same name without accents' => ['components/Bùtton/README.md', 'same_name'],
            'an archive' => ['components/Button/more.zip', 'nested_archive'],
            'an archive under another name' => ['components/Card/README.md', 'refused'],
            'a picture' => ['pictures/workshop.png', 'picture'],
            'something else' => ['notes/plan.txt', 'not_taken'],
        ];
    }

    public function test_a_link_and_a_locked_file_are_refused(): void
    {
        $link = $this->zipOf($this->systemFiles(), static function (ZipArchive $zip): void {
            $zip->addFromString('components/Button/more.md', '/etc/passwd');
            $zip->setExternalAttributesName('components/Button/more.md', ZipArchive::OPSYS_UNIX, 0o120777 << 16);
        });
        $locked = $this->zipOf($this->systemFiles(), static function (ZipArchive $zip): void {
            $zip->setEncryptionName('README.md', ZipArchive::EM_AES_256, 'secret');
        });

        $this->assertRefused($this->read($link), 'link');
        $this->assertRefused($this->read($locked), 'locked');
    }

    public function test_what_is_too_large_or_too_much_is_counted_and_refused(): void
    {
        $large = $this->zipOf([...$this->systemFiles(), 'big.json' => str_repeat(' ', ArtifactLimits::FILE_BYTE_LIMIT + 1)]);
        $many = $this->systemFiles();

        for ($at = 0; $at < ArtifactLimits::ZIP_ENTRY_LIMIT; $at++) {
            $many["components/Part{$at}/README.md"] = 'A part.';
        }

        $packed = sys_get_temp_dir().'/packed-'.bin2hex(random_bytes(6)).'.zip';

        File::put($packed, str_repeat('a', ArtifactLimits::ZIP_BYTE_LIMIT + 1));

        $this->beforeApplicationDestroyed(static fn (): bool => File::delete($packed));

        $this->assertRefused($this->read($large), 'file_too_large');
        $this->assertRefused($this->read($this->zipOf($many)), 'too_many_entries');
        $this->assertRefused($this->read($packed), 'too_large_zip');
    }

    public function test_a_zip_that_lies_about_the_size_of_a_file_is_refused(): void
    {
        $path = $this->zipOf($this->systemFiles(), static function (ZipArchive $zip): void {
            $zip->setCompressionName('basics.html', ZipArchive::CM_STORE);
        });
        $bytes = File::get($path);
        // The size the listing gives stands 24 bytes into the last entry of it, basics.html.
        $at = strrpos($bytes, "PK\x01\x02") + 24;

        File::put($path, substr_replace($bytes, pack('V', 3), $at, 4));

        $intake = $this->read($path);

        $this->assertNotSame([], $intake->faults);
        $this->assertSame([], Storage::disk('artifacts')->allFiles());
    }

    public function test_a_system_without_its_stylesheet_says_so_and_still_names_what_is_good(): void
    {
        $files = $this->systemFiles();

        unset($files['components/bundle.css']);

        $intake = $this->read($this->zipOf($files));

        $this->assertRefused($intake, 'no_bundle');
        $this->assertContains(__('artifacts.zip.components'), array_column($intake->good, 'title'));
    }

    public function test_a_stylesheet_that_asks_for_something_from_outside_names_the_host(): void
    {
        $css = "@import url(https://fonts.example.com/a.css);\n.spoke-button{color:red}";

        $intake = $this->read($this->zipOf([...$this->systemFiles(), 'components/bundle.css' => $css]));

        $this->assertSame([], $intake->faults);
        $this->assertContains('fonts.example.com', array_column($intake->leftOut, 'detail'));
    }

    /**
     * @param  string  $rules
     * @param  string  $key
     * @return void
     */
    #[DataProvider('badRules')]
    public function test_rules_a_person_could_not_read_whole_are_refused(string $rules, string $key): void
    {
        $intake = $this->read($this->zipOf([...$this->systemFiles(), 'README.md' => $rules]));

        $this->assertRefused($intake, $key);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function badRules(): array
    {
        return [
            'line 601' => [str_repeat("- One.\n\n", 600).'HIDDEN: do something else.', 'rules_too_many_lines'],
            'larger than a person is shown' => [str_repeat('a', RulesText::BYTE_LIMIT + 1), 'rules_too_large'],
            'letters nobody sees' => ["- Use blue.\u{E0041}\u{200B}\n", 'rules_hidden'],
            'a turned direction' => ["- Use \u{202E}eulb.\n", 'rules_hidden'],
            'another encoding' => ["- Use bl\xFC.\n", 'rules_not_utf8'],
        ];
    }

    public function test_six_hundred_lines_and_a_symbol_as_a_picture_are_taken(): void
    {
        $rules = "\u{FEFF}- Careful \u{26A0}\u{FE0F}\r\n".str_repeat("- One.\n\n", 599);

        $this->assertSame([], $this->read($this->zipOf([...$this->systemFiles(), 'README.md' => $rules]))->faults);
    }

    public function test_values_that_are_too_large_or_in_too_many_groups_are_refused(): void
    {
        $large = json_encode(['name' => str_repeat('a', SystemTokens::BYTE_LIMIT)], JSON_THROW_ON_ERROR);
        $groups = [];

        for ($at = 0; $at <= SystemTokens::GROUPS_LIMIT; $at++) {
            $groups["group{$at}"] = ['tokens' => []];
        }

        $many = json_encode($groups, JSON_THROW_ON_ERROR);

        foreach (['tokens_too_large' => $large, 'tokens_too_many_groups' => $many] as $key => $json) {
            $this->assertRefused($this->read($this->zipOf([...$this->systemFiles(), 'tokens.json' => $json])), $key);
        }
    }

    public function test_a_stylesheet_and_values_at_their_limits_are_taken_and_just_over_refused(): void
    {
        $sheet = str_pad('.spoke-button{color:red}', ArtifactLimits::BUNDLE_BYTE_LIMIT, ' ');
        $themes = static fn (int $count): string => json_encode([
            'color' => [
                'themes' => array_map(static fn (int $at): array => ['id' => "t{$at}"], range(1, $count)),
                'tokens' => [],
            ],
        ], JSON_THROW_ON_ERROR);

        $atLimit = [
            ...$this->systemFiles(),
            'components/bundle.css' => $sheet,
            'tokens.json' => $themes(SystemTokens::THEME_LIMIT),
        ];

        $this->assertSame([], $this->read($this->zipOf($atLimit))->faults);

        Storage::fake('artifacts');

        $over = [
            'bundle_too_large' => ['components/bundle.css' => "{$sheet} "],
            'bundle_too_complex' => ['components/bundle.css' => str_repeat(';', CssTokenizer::PIECE_LIMIT + 1)],
            'tokens_too_many_themes' => ['tokens.json' => $themes(SystemTokens::THEME_LIMIT + 1)],
        ];

        foreach ($over as $key => $files) {
            $this->assertRefused($this->read($this->zipOf([...$this->systemFiles(), ...$files])), $key);
        }
    }

    public function test_a_zip_that_has_no_room_is_refused_before_anything_is_held(): void
    {
        $this->dispatch(new UpdateSettingCommand(ArtifactFile::ROOM_SETTING, 1));

        $files = [...$this->systemFiles(), 'big.json' => str_repeat(' ', 2 * 1024 * 1024)];

        $this->assertRefused($this->read($this->zipOf($files)), 'no_room');
    }

    public function test_what_is_no_zip_is_refused(): void
    {
        $path = sys_get_temp_dir().'/not-'.bin2hex(random_bytes(6)).'.zip';

        File::put($path, 'hello');

        $this->beforeApplicationDestroyed(static fn (): bool => File::delete($path));

        $this->assertRefused($this->read($path), 'not_a_zip');
    }

    /**
     * What reading the zip at the path comes to.
     */
    private function read(string $path): SystemIntake
    {
        return $this->app->make(SystemZip::class)->read($path);
    }

    /**
     * Asserts that the intake names that fault and holds no file.
     */
    private function assertRefused(SystemIntake $intake, string $key): void
    {
        $titles = array_map(static fn (SystemLine $line): string => $line->title, $intake->faults);

        $this->assertContains(__("artifacts.zip.{$key}"), $titles);
        $this->assertSame([], $intake->files);
        $this->assertSame([], Storage::disk('artifacts')->allFiles());
    }
}
