<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each command's id properties, such as inboxId or agentIds, and each model class, for the rule that a command never
 * carries the ids of two models where one is read through the other.
 *
 * @phpstan-type CommandIds array{fact: 'command', class: string, line: int, ids: list<string>}
 * @phpstan-type ModelClass array{fact: 'model', class: string}
 *
 * @implements FileScan<CommandIds|ModelClass>
 */
final readonly class CommandIdScan implements FileScan
{
    private const string ID_NAME = '/^[a-z][A-Za-z]*Ids?$/';

    public function key(): string
    {
        return 'command-ids-1';
    }

    /**
     * @return list<CommandIds|ModelClass>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (Reflector::extendsType($name, Model::class) && ! $class->isAbstract()) {
                $facts[] = ['fact' => 'model', 'class' => $name];
            }

            if (Reflector::matchesType($name, Command::class) && ! $class->isAbstract()) {
                $facts[] = ['fact' => 'command', 'class' => $name, 'line' => $class->getStartLine(), 'ids' => self::idsOf($class)];
            }
        }

        return $facts;
    }

    /**
     * The names of the constructor's promoted properties that hold an id or a list of ids.
     *
     * @return list<string>
     */
    private static function idsOf(Class_ $class): array
    {
        $ids = [];

        foreach ($class->getMethod('__construct')?->params ?? [] as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
            $isId = $parameter->flags !== 0 && preg_match(self::ID_NAME, $name) === 1;

            if ($isId) {
                $ids[] = $name;
            }
        }

        return $ids;
    }
}
