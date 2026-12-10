<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * What breaks the rule that Support holds only reusable code others use: an interface outside the Contracts folder of
 * the class it lets tests swap, a class implementing a project contract other than such a swap point, a class of an
 * acting kind, an exception away from the class that throws it, and a trait that only one subject uses. Each fault is
 * "<type>: <what to do>".
 *
 * @extends ArchitectureValidator<array{type: string, kind: string, implements: list<string>, traits: list<string>}>
 */
final readonly class SupportCodeValidator extends ArchitectureValidator
{
    /**
     * The folders and name endings of the kinds of class that act: they listen, read, decide, handle or run.
     */
    private const string ACTING_FOLDER = '#/(Listeners|Repositories|Queries|Policies|Observers|Commands|Jobs|States|Events|Models|Controllers|Pages)/#';

    private const string ACTING_NAME = '/(Listener|Repository|Query|Policy|Observer|Handler|Job|Controller|Command)$/';

    private const string BESIDE_SOURCE = '#^/([A-Z][A-Za-z]+/)?Exceptions/[A-Z][A-Za-z]+\.php$#';

    /**
     * @param  string  $supportFolder  the Support folder judged, from the project's folder
     * @param  string  $supportNamespace  its namespace, such as App\Support
     * @param  list<string>  $projectNamespaces  the namespace roots of the project's own contracts
     */
    public function __construct(
        private string $supportFolder = 'app/Support',
        private string $supportNamespace = 'App\\Support',
        private array $projectNamespaces = ['App', 'Domain'],
    ) {}

    public function key(): string
    {
        return 'support-code:1:'.$this->supportNamespace;
    }

    /**
     * Keeps the types of Support and the types that use one of its traits.
     */
    public function collect(ParsedFile $file): array
    {
        $shapes = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            if ($type->namespacedName === null) {
                continue;
            }

            $shape = self::shapeOf($type);

            if ($this->isSupportType($shape['type']) || $this->usesSupportTrait($shape)) {
                $shapes[] = $shape;
            }
        }

        return $shapes;
    }

    /**
     * @param  array<string, list<array{type: string, kind: string, implements: list<string>, traits: list<string>}>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $supportFolder = base_path($this->supportFolder);
        $traitSubjects = $this->subjectsUsingTraits($facts);
        $faults = [];

        foreach ($facts as $path => $shapes) {
            if (! str_starts_with($path, $supportFolder.'/')) {
                continue;
            }

            $relative = substr($path, strlen($supportFolder));

            foreach ($shapes as $shape) {
                $fault = $this->faultOf($shape, $relative, $traitSubjects);

                if ($fault !== null) {
                    $faults[] = "{$shape['type']}: {$fault}";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    public function message(): string
    {
        return 'Support holds only reusable code others use: move each class named to the subject it acts for.';
    }

    /**
     * @return array{type: string, kind: string, implements: list<string>, traits: list<string>}
     */
    private static function shapeOf(ClassLike $type): array
    {
        $contracts = $type instanceof Class_ || $type instanceof Enum_ ? $type->implements : [];
        $uses = NodeIndex::findInstanceOf($type->stmts, TraitUse::class);

        return [
            'type' => $type->namespacedName->toString(),
            'kind' => self::kindOf($type),
            'implements' => self::namesOf($contracts),
            'traits' => self::namesOf(array_merge([], ...array_map(fn (TraitUse $use) => $use->traits, $uses))),
        ];
    }

    private static function kindOf(ClassLike $type): string
    {
        return match (true) {
            $type instanceof Interface_ => 'interface',
            $type instanceof Trait_ => 'trait',
            $type instanceof Enum_ => 'enum',
            default => 'class',
        };
    }

    /**
     * @param  array<Name>  $names
     * @return list<string>
     */
    private static function namesOf(array $names): array
    {
        return array_values(array_map(fn (Name $name) => $name->toString(), $names));
    }

    private function isSupportType(string $type): bool
    {
        return str_starts_with($type, $this->supportNamespace.'\\');
    }

    /**
     * @param  array{type: string, kind: string, implements: list<string>, traits: list<string>}  $shape
     */
    private function usesSupportTrait(array $shape): bool
    {
        return array_any($shape['traits'], $this->isSupportType(...));
    }

    /**
     * @param  array{type: string, kind: string, implements: list<string>, traits: list<string>}  $shape
     * @param  array<string, array<string, true>>  $traitSubjects
     */
    private function faultOf(array $shape, string $relative, array $traitSubjects): string|null
    {
        $short = class_basename($shape['type']);
        $isClass = $shape['kind'] === 'class';
        $isInException = str_contains($relative, '/Exceptions/');
        $isActing = self::regexMatch(self::ACTING_FOLDER, $relative) === 1
            || self::regexMatch(self::ACTING_NAME, $short) === 1;
        $subjects = $traitSubjects[$shape['type']] ?? [];

        return match (true) {
            $shape['kind'] === 'interface' && ! $this->isSwapPoint($shape['type'])
                => 'an interface lives in the Contracts folder of the Support class it lets tests swap, or in its subject',
            $isClass && ! $isInException && $this->implementsProjectContract($shape)
                => 'it implements a project contract, so it is a part of that contract\'s subject, away from Support',
            $isActing
                => 'it acts (listens, reads, decides, handles or runs), so it belongs to the subject it acts for',
            $isClass && $isInException && self::regexMatch(self::BESIDE_SOURCE, $relative) !== 1
                => 'an exception lives in an Exceptions folder beside the class that throws it',
            $shape['kind'] === 'trait' && count($subjects) === 1
                => 'a trait only '.array_key_first($subjects).' uses belongs in that subject',
            default => null,
        };
    }

    /**
     * Whether the interface sits in the Contracts folder of a class in Support, such as App\Support\Time\Contracts.
     */
    private function isSwapPoint(string $type): bool
    {
        $support = self::regexQuote($this->supportNamespace, '/');

        return self::regexMatch('/^'.$support.'\\\\[A-Z][A-Za-z]+\\\\Contracts\\\\[A-Z][A-Za-z]+$/', $type) === 1;
    }

    /**
     * @param  array{type: string, kind: string, implements: list<string>, traits: list<string>}  $shape
     */
    private function implementsProjectContract(array $shape): bool
    {
        return array_any($shape['implements'], $this->isProjectContract(...));
    }

    private function isProjectContract(string $contract): bool
    {
        $isProject = array_any($this->projectNamespaces, fn (string $root) => str_starts_with($contract, $root.'\\'));

        return $isProject && ! $this->isSwapPoint($contract);
    }

    /**
     * For each trait of Support, the subjects outside Support whose classes use it.
     *
     * @param  array<string, list<array{type: string, kind: string, implements: list<string>, traits: list<string>}>>  $facts
     * @return array<string, array<string, true>>
     */
    private function subjectsUsingTraits(array $facts): array
    {
        $subjects = [];

        foreach ($facts as $shapes) {
            foreach ($shapes as $shape) {
                if ($this->isSupportType($shape['type'])) {
                    continue;
                }

                foreach ($shape['traits'] as $trait) {
                    if ($this->isSupportType($trait)) {
                        $subjects[$trait][$this->subjectOf($shape['type'])] = true;
                    }
                }
            }
        }

        return $subjects;
    }

    /**
     * The subject a type belongs to: the part of its namespace after the project root it sits under, so App\Tasks\...
     * is App\Tasks and Domain\Tasks\... is Domain\Tasks.
     */
    private function subjectOf(string $type): string
    {
        foreach ($this->projectNamespaces as $root) {
            if (str_starts_with($type, $root.'\\')) {
                return $root.'\\'.explode('\\', substr($type, strlen($root) + 1))[0];
            }
        }

        return $type;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('subject specific code is refused and general code passes', ['tests/Fixtures/SupportCode'], ['Tests\Fixtures\SupportCode\Support\Concerns\FormatsInvoices: a trait only Tests\Fixtures\SupportCode\Billing uses belongs in that subject', 'Tests\Fixtures\SupportCode\Support\Contracts\Billing: an interface lives in the Contracts folder of the Support class it lets tests swap, or in its subject', 'Tests\Fixtures\SupportCode\Support\InvoiceListener: it acts (listens, reads, decides, handles or runs), so it belongs to the subject it acts for', 'Tests\Fixtures\SupportCode\Support\InvoiceTotal: it implements a project contract, so it is a part of that contract\'s subject, away from Support'], judge: new SupportCodeValidator('tests/Fixtures/SupportCode/Support', 'Tests\Fixtures\SupportCode\Support', ['Tests\Fixtures\SupportCode']))];
    }
}
