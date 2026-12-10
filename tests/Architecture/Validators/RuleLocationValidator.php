<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Illuminate\Contracts\Validation\ValidationRule;
use Spatie\LaravelData\Support\Validation\ValidationRule as DataValidationRule;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A validation rule lives in its owner's Data\Validation\Rules folder and a validation attribute in its owner's
 * Data\Attributes\Rules folder: core's under App, a domain's under its own Domain\<Name>. Each fault names the class
 * and the folder it belongs in.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RuleLocationValidator extends ArchitectureValidator
{
    private const string RULE_FOLDER = 'Data\\Validation\\Rules';

    private const string ATTRIBUTE_FOLDER = 'Data\\Attributes\\Rules';

    // ----------[ Rule ]----------

    /**
     * @param  list<string>  $otherOwners  namespaces beside App and the domains that own a Data folder
     */
    public function __construct(private array $otherOwners = []) {}

    public function key(): string
    {
        return 'rule-location:1-'.sha1(implode('|', $this->otherOwners));
    }

    public function collect(ParsedFile $file): array
    {
        $misplaced = [];

        foreach ($file->classNames() as $class) {
            $folder = self::folderOf($class);

            if ($folder !== null && ! $this->isInFolder($class, $folder)) {
                $misplaced[] = "{$class} belongs in its owner's {$folder} folder";
            }
        }

        return $misplaced;
    }

    public function validate(array $facts): array
    {
        $misplaced = parent::validate($facts);
        sort($misplaced);

        return $misplaced;
    }

    public function message(): string
    {
        return 'Move each validation rule and attribute into its owner\'s Data folder.';
    }

    /**
     * The folder a class belongs in when it is a rule or an attribute; none for any other class.
     */
    private static function folderOf(string $class): string|null
    {
        if (! ParsedFile::isExistingClass($class)) {
            return null;
        }

        return match (true) {
            ParsedFile::extendsType($class, ValidationRule::class) => self::RULE_FOLDER,
            ParsedFile::extendsType($class, DataValidationRule::class) => self::ATTRIBUTE_FOLDER,
            default => null,
        };
    }

    private function isInFolder(string $class, string $folder): bool
    {
        $namespace = substr($class, 0, (int) strrpos($class, '\\'));
        $owners = ['App', 'Domain\\\\\w+', ...array_map(self::regexQuote(...), $this->otherOwners)];
        $pattern = '/^(?:'.implode('|', $owners).')\\\\'.self::regexQuote($folder).'$/';

        return self::regexMatch($pattern, $namespace) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a rule or attribute outside its folder is listed and one inside is not', ['tests/Fixtures/RuleLocation'], ['Tests\Fixtures\RuleLocation\Support\LooseAttribute belongs in its owner\'s Data\Attributes\Rules folder', 'Tests\Fixtures\RuleLocation\Support\LooseRule belongs in its owner\'s Data\Validation\Rules folder'], judge: new RuleLocationValidator(['Tests\Fixtures\RuleLocation']))];
            }
        };
    }
}
