<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * The frontend file mover, tools/refactoring/move-frontend.php: a component moved with its test is imported by its new
 * folder everywhere, relatively when near and through an alias when far, and a dry run writes nothing.
 */
final class MoveFrontendToolTest extends TestCase
{
    private const string OLD = 'resources/js/components/form/Pair.vue';

    private const string NEW = 'resources/js/pages/account/partials/Pair.vue';

    private string $tree;

    protected function setUp(): void
    {
        $this->tree = sys_get_temp_dir().'/move-frontend-'.bin2hex(random_bytes(4));
        $this->write('vite.domains.ts', "export const domainAliases = {\n    '@components': 'resources/js/components',\n};\n");
        $this->write(self::OLD, "<script setup lang=\"ts\">\nimport Field from \"./Field.vue\";\n</script>\n");
        $this->write('resources/js/components/form/Pair.test.ts', "import Pair from \"@components/form/Pair.vue\";\n");
        $this->write('resources/js/components/form/Field.vue', "<template><input /></template>\n");
        $this->write('resources/js/pages/account/Name.vue', "<script setup lang=\"ts\">\nimport Pair from \"@components/form/Pair.vue\";\n</script>\n");
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->tree));
    }

    public function test_a_moved_component_and_its_test_are_imported_from_their_new_folder(): void
    {
        $this->move(self::OLD.':'.self::NEW, '--apply');

        $this->assertFileDoesNotExist($this->tree.'/'.self::OLD);
        $this->assertStringContainsString('"./partials/Pair.vue"', $this->read('resources/js/pages/account/Name.vue'));
        $this->assertStringContainsString('"./Pair.vue"', $this->read('resources/js/pages/account/partials/Pair.test.ts'));
        $this->assertStringContainsString('"@components/form/Field.vue"', $this->read(self::NEW));
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $printed = $this->move(self::OLD.':'.self::NEW);

        $this->assertStringContainsString('rewrite resources/js/pages/account/Name.vue', $printed);
        $this->assertFileExists($this->tree.'/'.self::OLD);
    }

    private function write(string $path, string $source): void
    {
        $file = $this->tree.'/'.$path;
        $folder = dirname($file);

        if (! is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        file_put_contents($file, $source);
    }

    private function read(string $path): string
    {
        return (string) file_get_contents($this->tree.'/'.$path);
    }

    private function move(string ...$arguments): string
    {
        $tool = dirname(__DIR__, 3).'/tools/refactoring/move-frontend.php';
        $command = [PHP_BINARY, $tool, '--root='.$this->tree, ...array_values($arguments)];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($process);
        $printed = (string) stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        proc_close($process);

        return $printed;
    }
}
