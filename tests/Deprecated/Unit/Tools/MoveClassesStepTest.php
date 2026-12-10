<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Tools;

use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\RefactorTools\Moving\Bulb;
use Tests\Fixtures\RefactorTools\Moving\Socket;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;

/**
 * A class move on the shared tree: the class gets its new name, namespace and file, and every name, import, string and
 * comment that pointed at it points at the new class; the class left behind is imported by the moved one. Nothing is
 * written.
 */
final class MoveClassesStepTest extends TestCase
{
    private const string MOVED = 'Tests\\Fixtures\\RefactorTools\\Moving\\Parts\\Filament';

    public function test_the_class_and_every_name_of_it_move_together(): void
    {
        $folder = (string) realpath(__DIR__.'/../../Fixtures/RefactorTools/Moving');
        $tree = new CodebaseTree(["{$folder}/Bulb.php", "{$folder}/Socket.php"]);
        $root = (string) realpath(__DIR__.'/../../..');

        new MoveClassesStep([Bulb::class => self::MOVED], $root)($tree);
        new Committer(false)->commit($tree, 'move');

        $files = [];

        foreach ($tree->touchedFiles() as $file) {
            $files[basename($file->path)] = $file->committedCode();
        }

        ksort($files);
        $this->assertSame(['Filament.php', 'Socket.php'], array_keys($files));
        $this->assertStringNotContainsString('Bulb', $files['Socket.php']);
        $this->assertSame([self::MOVED], self::namesOf($files['Socket.php'], 'Filament'));
        $this->assertSame([Socket::class], self::namesOf($files['Filament.php'], 'Socket'));
    }

    /**
     * Every full name the code's names resolve to whose last part is the short name.
     *
     * @return list<string>
     */
    private static function namesOf(string $code, string $short): array
    {
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code) ?? [];
        $resolved = new NodeTraverser(new NameResolver())->traverse($statements);
        $names = new NodeFinder()->findInstanceOf($resolved, Name::class);
        $matching = array_filter($names, static fn (Name $name) => $name->getLast() === $short);

        return array_values(array_unique(array_map(static fn (Name $name) => $name->toString(), $matching)));
    }
}
