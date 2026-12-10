<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Tools\MoveFrontend;

/**
 * The frontend file mover: a component moved with its test is imported by its new folder everywhere, relatively when
 * near and through an alias when far, and nothing is written.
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
        $files = $this->move(self::OLD.':'.self::NEW);

        $this->assertTrue($files[$this->tree.'/'.self::OLD]->isDeleted());
        $this->assertStringContainsString('"./partials/Pair.vue"', $files[$this->tree.'/resources/js/pages/account/Name.vue']->committedCode());
        $this->assertStringContainsString('"./Pair.vue"', $files[$this->tree.'/resources/js/pages/account/partials/Pair.test.ts']->committedCode());
        $this->assertStringContainsString('"@components/form/Field.vue"', $files[$this->tree.'/'.self::NEW]->committedCode());
    }

    public function test_nothing_is_written(): void
    {
        $this->move(self::OLD.':'.self::NEW);

        $this->assertFileExists($this->tree.'/'.self::OLD);
        $this->assertFileDoesNotExist($this->tree.'/'.self::NEW);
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

    /**
     * The files the run touched, by path.
     *
     * @return array<string, TreeFile>
     */
    private function move(string $pair): array
    {
        $tree = new CodebaseTree([]);
        $tool = MoveFrontend::fromArguments([$pair, '--root='.$this->tree]);

        $tool->run($tree, new Committer(false), new Container());

        $files = [];

        foreach ($tree->touchedFiles() as $file) {
            $files[$file->path] = $file;
        }

        return $files;
    }
}
