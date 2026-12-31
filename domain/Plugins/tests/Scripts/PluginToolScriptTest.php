<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Scripts;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that runs a tool of a plugin, for real in a temporary folder.
 */
#[TestSubject('domain/Plugins/resources/tool/tool.sh')]
final class PluginToolScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'domain/Plugins/resources/tool/tool.sh';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/plugin-tool-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_command_finds_the_files_of_the_plugin_and_the_fields_of_the_agent(): void
    {
        $result = $this->resultOf(['sh', 'tools/show.sh', "{$this->folder}/input.json"]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('shown: {"text":"two words"}', $result->output());
    }

    public function test_the_command_finds_the_files_the_agent_named_at_their_own_paths(): void
    {
        $named = self::packed(['src/With space.php' => base64_encode("<?php\n")]);
        $command = ['cat', "{$this->folder}/named/src/With space.php"];

        $result = $this->resultOf($command, [
            'NAMED_0' => substr($named, 0, 10),
            'NAMED_1' => substr($named, 10),
        ]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("<?php\n", $result->output());
    }

    public function test_the_exit_code_is_that_of_the_command(): void
    {
        $this->assertSame(3, $this->resultOf(['sh', '-c', 'exit 3'])->exitCode());
    }

    /**
     * How the command ends, with one file of the plugin and one field.
     *
     * @param  non-empty-list<string>  $command
     * @param  array<string, string>  $values  what else the container gets
     * @return ProcessResult
     */
    private function resultOf(array $command, array $values = []): ProcessResult
    {
        $input = self::packed(['text' => 'two words']);

        $environment = [
            'WORK_FOLDER' => $this->folder,
            'INPUT_0' => substr($input, 0, 10),
            'INPUT_1' => substr($input, 10),
            'FILES' => self::packed(['tools/show.sh' => base64_encode('printf "shown: "; cat "$1"')]),
            ...$values,
        ];

        return Process::env($environment)->run(['sh', base_path(self::SCRIPT), ...$command]);
    }

    /**
     * The values as the journal gives them to the container.
     *
     * @param  array<string, string>  $values
     * @return string
     */
    private static function packed(array $values): string
    {
        return base64_encode((string) gzencode((string) json_encode($values)));
    }
}
