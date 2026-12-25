<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Authorization\WithoutPolicy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Attributes\Name as ToolName;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * A tool that changes a record with a policy and declares none: its command names a child with a policy, or the root the
 * tool is named after, or a controller with a policy runs the same command. A record of the tool's domain that has no
 * policy at all says so with #[WithoutPolicy]. Each fault is "Class<TAB>why".
 *
 * @phpstan-type Fact array{
 *     type: 'tool'|'command'|'controller'|'policy'|'open',
 *     class: string,
 *     toolName: string,
 *     children: list<string>,
 *     roots: list<string>,
 *     commands: list<string>,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ToolPolicyValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tool-policies:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';
            $command = self::commandOf($class);
            $hasPolicy = self::attributesNamed($class, 'Policy') !== [];

            if ($command !== '' && ! $hasPolicy) {
                $facts[] = self::fact('tool', $name, self::toolNameOf($class), commands: [$command]);
            }

            if (str_ends_with($name, 'Command')) {
                $children = self::recordsMarked($class, Child::class);

                $facts[] = self::fact('command', $name, '', $children, self::recordsMarked($class, Target::class));
            }

            if (str_ends_with($name, 'Controller') && $hasPolicy) {
                $facts[] = self::fact('controller', $name, '', commands: self::commandsMadeIn($class));
            }

            if (str_contains($name, '\\Policies\\')) {
                $facts[] = self::fact('policy', $name, '');
            }

            if (self::attributesNamed($class, ClassNameText::shortName(WithoutPolicy::class)) !== []) {
                $facts[] = self::fact('open', $name, '');
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $byType = ['tool' => [], 'command' => [], 'controller' => [], 'policy' => [], 'open' => []];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $byType[$fact['type']][$fact['class']] = $fact;
        }

        ksort($byType['controller']);

        $faults = [];

        foreach ($byType['tool'] as $tool) {
            $reason = self::changedRecordOf($tool, $byType['command'], $byType['policy'])
                ?? self::controllerOf($tool, $byType['controller'])
                ?? self::undecidedRecordOf($tool, $byType['command'], [...$byType['policy'], ...$byType['open']]);

            if ($reason !== null) {
                $faults[] = ClassNameText::shortName($tool['class'])."\t{$reason}";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Say who may use the tool with #[Policy(Model::class, Authorize::...)], as the page of the record does. '
            .'Has the model no policy on purpose? Say why on it with #[WithoutPolicy].';
    }

    /**
     * Which record with a policy the tool changes; null for none. A tool that makes a record only names another one of the
     * same type, such as the message it answers.
     *
     * @param  Fact  $tool
     * @param  array<string, Fact>  $commands
     * @param  array<string, Fact>  $policies
     * @return string|null
     */
    private static function changedRecordOf(array $tool, array $commands, array $policies): string|null
    {
        $command = $commands[$tool['commands'][0]] ?? null;

        if ($command === null) {
            return null;
        }

        $namedRoots = array_filter(
            $command['roots'],
            static fn (string $root): bool => str_starts_with($tool['toolName'], self::subjectOf($root)),
        );

        $changedChildren = array_filter(
            $command['children'],
            static fn (string $child): bool => $tool['toolName'] !== self::subjectOf($child).'create',
        );

        foreach ([...$changedChildren, ...$namedRoots] as $record) {
            if (isset($policies[self::policyOf($record)])) {
                return 'changes '.ClassNameText::shortName($record).', which has a policy';
            }
        }

        return null;
    }

    /**
     * Which controller with a policy runs the tool's command; null for none.
     *
     * @param  Fact  $tool
     * @param  array<string, Fact>  $controllers
     * @return string|null
     */
    private static function controllerOf(array $tool, array $controllers): string|null
    {
        foreach ($controllers as $controller) {
            if (in_array($tool['commands'][0], $controller['commands'], true)) {
                return 'runs the command of '.ClassNameText::shortName($controller['class']).', which has a policy';
            }
        }

        return null;
    }

    /**
     * Which record of its own domain the tool changes that has no policy, while the model gives no reason for that; null
     * for none.
     *
     * @param  Fact  $tool
     * @param  array<string, Fact>  $commands
     * @param  array<string, Fact>  $decided  the policies, and the models without one on purpose
     * @return string|null
     */
    private static function undecidedRecordOf(array $tool, array $commands, array $decided): string|null
    {
        $command = $commands[$tool['commands'][0]] ?? ['children' => [], 'roots' => []];
        $domain = strstr($tool['class'], '\\Mcp\\', true);

        foreach ([...$command['children'], ...$command['roots']] as $record) {
            $isOfDomain = strstr($record, '\\Models\\', true) === $domain;

            if ($isOfDomain && ! isset($decided[$record]) && ! isset($decided[self::policyOf($record)])) {
                return 'changes '.ClassNameText::shortName($record).', which has no policy';
            }
        }

        return null;
    }

    /**
     * How the name of a tool about the model begins, such as "chat_marks_".
     */
    private static function subjectOf(string $model): string
    {
        $shortName = ClassNameText::shortName($model);

        return Str::plural(Str::snake($shortName)).'_';
    }

    /**
     * The policy of a model, in Policies beside its Models.
     */
    private static function policyOf(string $model): string
    {
        return str_replace('\\Models\\', '\\Policies\\', $model).'Policy';
    }

    /**
     * The command a tool names as the one it runs; blank for a class that is no such tool.
     */
    private static function commandOf(Class_ $class): string
    {
        $value = $class->getProperty('command')?->props[0]->default;

        if ($value instanceof ClassConstFetch && $value->class instanceof Name) {
            return CodebaseTree::resolvedNameOf($value->class);
        }

        return '';
    }

    /**
     * The name an agent calls the tool by; blank for a tool without one.
     */
    private static function toolNameOf(Class_ $class): string
    {
        foreach (self::attributesNamed($class, ClassNameText::shortName(ToolName::class)) as $attribute) {
            $value = $attribute->args[0]->value ?? null;

            if ($value instanceof String_) {
                return $value->value;
            }
        }

        return '';
    }

    /**
     * The models the command's properties are marked with as a target or a child.
     *
     * @param  Class_  $class
     * @param  class-string  $mark
     * @return list<string>
     */
    private static function recordsMarked(Class_ $class, string $mark): array
    {
        $records = [];

        foreach (NodeIndex::findInstanceOf([$class], Attribute::class) as $attribute) {
            $record = $attribute->args[0]->value ?? null;
            $isMark = CodebaseTree::resolvedNameOf($attribute->name) === $mark;

            if ($isMark && $record instanceof ClassConstFetch && $record->class instanceof Name) {
                $records[] = CodebaseTree::resolvedNameOf($record->class);
            }
        }

        return $records;
    }

    /**
     * The commands the class makes.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function commandsMadeIn(Class_ $class): array
    {
        $commands = [];

        foreach (NodeIndex::findInstanceOf([$class], New_::class) as $made) {
            $name = $made->class instanceof Name ? CodebaseTree::resolvedNameOf($made->class) : '';

            if (str_ends_with($name, 'Command')) {
                $commands[] = $name;
            }
        }

        return $commands;
    }

    /**
     * The attributes of the class with the short name.
     *
     * @param  Class_  $class
     * @param  string  $shortName
     * @return list<Attribute>
     */
    private static function attributesNamed(Class_ $class, string $shortName): array
    {
        $attributes = array_merge([], ...array_column($class->attrGroups, 'attrs'));

        return array_values(array_filter(
            $attributes,
            static fn (Attribute $attribute): bool => $attribute->name->getLast() === $shortName,
        ));
    }

    /**
     * @param  'tool'|'command'|'controller'|'policy'|'open'  $type
     * @param  string  $class
     * @param  string  $toolName
     * @param  list<string>  $children
     * @param  list<string>  $roots
     * @param  list<string>  $commands
     * @return Fact
     */
    private static function fact(
        string $type,
        string $class,
        string $toolName,
        array $children = [],
        array $roots = [],
        array $commands = [],
    ): array {
        return [
            'type' => $type,
            'class' => $class,
            'toolName' => $toolName,
            'children' => $children,
            'roots' => $roots,
            'commands' => $commands,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * A tool without the policy of its record or of its controller is found, and one whose record has no policy and gives
     * no reason. One that declares it is not, or one that changes a record without a policy on purpose.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a tool that changes a record with a policy and names none is found',
                        ['tests/Fixtures/ToolPolicies'],
                        [
                            "ApproveDraftTool\truns the command of ApproveDraftController, which has a policy",
                            "DeleteNoteTool\tchanges Note, which has a policy",
                            "MoveFolderTool\tchanges Folder, which has no policy",
                            "MoveSheetTool\tchanges Sheet, which has a policy",
                        ],
                    ),
                ];
            }
        };
    }
}
