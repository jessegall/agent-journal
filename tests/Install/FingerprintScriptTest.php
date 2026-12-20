<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;

#[ScriptTest('scripts/lib/fingerprint.sh')]
final class FingerprintScriptTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-fingerprint-'.Str::random(8);

        $this->write('.dockerignore', "# Never in an image.\nvendor\ndomain/*/tests\nstorage/**\n!storage/.gitignore\n");
        $this->write('app/Journal.php', 'one');
        $this->write('app/a file with spaces.php', 'two');
    }

    public function test_the_fingerprint_changes_with_a_files_text_its_name_and_a_new_file(): void
    {
        $before = $this->fingerprint();

        $this->assertSame($before, $this->fingerprint());

        $this->write('app/a file with spaces.php', 'three');

        $withNewText = $this->fingerprint();

        File::move("{$this->folder}/app/Journal.php", "{$this->folder}/app/Diary.php");

        $withNewName = $this->fingerprint();

        $this->write('app/New.php', 'four');

        $fingerprints = [$before, $withNewText, $withNewName, $this->fingerprint()];

        $this->assertSame($fingerprints, array_values(array_unique($fingerprints)));
    }

    public function test_what_no_image_holds_leaves_the_fingerprint_as_it_is(): void
    {
        $before = $this->fingerprint();

        $this->write('vendor/package/Code.php', 'left out');
        $this->write('domain/Tasks/tests/TaskTest.php', 'left out');
        $this->write('storage/logs/journal.log', 'left out');
        $this->write('backups/one.sql', 'left out');

        $this->assertSame($before, $this->fingerprint());

        $this->write('domain/Tasks/src/Task.php', 'kept');

        $this->assertNotSame($before, $this->fingerprint());
    }

    public function test_a_folder_that_is_not_there_is_missing(): void
    {
        File::deleteDirectory("{$this->folder}/app");

        $this->assertSame('missing', $this->fingerprint('/app'));
    }

    /**
     * Writes a file of the build context, with its folders.
     */
    private function write(string $path, string $text): void
    {
        $file = "{$this->folder}/{$path}";

        File::ensureDirectoryExists(dirname($file));
        File::put($file, $text);
    }

    /**
     * The fingerprint the update works out for the context, with the backups left out by name.
     */
    private function fingerprint(string $subfolder = '/.'): string
    {
        $script = '. "$1"; hash_context "$2" "$3" backups';
        $library = base_path('scripts/lib/fingerprint.sh');
        $context = $this->folder.$subfolder;

        $result = Process::run(['sh', '-c', $script, 'sh', $library, $context, "{$this->folder}/.dockerignore"])->throw();

        return trim($result->output());
    }
}
