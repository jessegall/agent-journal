<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Container\Container;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\Names\TextKeyWriter;

#[TestSubject(TextKeyWriter::class)]
final class TextKeyWriterTest extends EngineTestCase
{
    public function test_it_does_not_read_an_excluded_file(): void
    {
        $root = base_path('tests/Fixtures/RefactorTools/TextKeyWalk');
        $tree = new CodebaseTree(["{$root}/app/Example.php", "{$root}/tests/must-not-be-read.php"], $root);

        new TextKeyWriter()->run($tree, new Committer(false), new Container());

        $this->assertNotEmpty(iterator_to_array($tree->touchedFiles()));
    }
}
