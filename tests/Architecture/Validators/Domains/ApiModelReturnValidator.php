<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Contracts\DomainApi;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\NameUse;
use Tests\Architecture\Support\ReturnNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\ApiResourceWriter;

/**
 * A public method of a domain's API that gives back a model, alone, in an Option or in a list, so another domain could
 * change it or read its relations. Each fault is "line<TAB>Api::method<TAB>Model".
 *
 * @extends CodeValidator<string>
 */
final readonly class ApiModelReturnValidator extends CodeValidator
{
    /**
     * The page of models another domain's list page shows, which is left to task 6985.
     */
    public const string PAGINATOR = 'Illuminate\Pagination\LengthAwarePaginator';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'api-model-return:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];
        $docNames = $file->docblockNames();

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name === null || ! ParsedFile::extendsType($name, DomainApi::class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                array_push($faults, ...self::faultsOf($class, $method, $docNames));
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A domain API gives back the Resource of a model, never the model, so no other domain can change it or read '
            .'its relations. Change them with php tools/refactor api-resources --apply, then declare a question a caller '
            .'still asks the model on its Resource.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ApiResourceWriter();
    }

    /**
     * The faults of one public method: one for each model it gives back.
     *
     * @param  Class_  $api
     * @param  ClassMethod  $method
     * @param  list<NameUse>  $docNames
     * @return list<string>
     */
    private static function faultsOf(Class_ $api, ClassMethod $method, array $docNames): array
    {
        $names = ReturnNameReader::namesOf($method, $docNames);

        if (! $method->isPublic() || in_array(self::PAGINATOR, $names, true)) {
            return [];
        }

        $models = array_filter($names, self::isModel(...));
        $apiName = $api->name?->toString();
        $faults = [];

        foreach (array_unique($models) as $model) {
            $shortName = class_basename($model);

            $faults[] = "{$method->getStartLine()}\t{$apiName}::{$method->name->toString()}\t{$shortName}";
        }

        return $faults;
    }

    /**
     * Whether the name is a model.
     */
    private static function isModel(string $name): bool
    {
        return ReturnNameReader::isClassName($name) && ParsedFile::extendsType($name, Model::class);
    }

    // ----------[ Tests ]----------

    /**
     * A domain API hands out no model.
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
                        'an API method giving back a model, an Option or a list of them is found, and one giving back a resource or a private one is not',
                        [
                            'tests/Fixtures/ApiModelReturns',
                        ],
                        [
                            "21\tLampsApi::find\tLamp",
                            "31\tLampsApi::all\tLamp",
                            "39\tLampsApi::brightest\tLamp",
                        ],
                    ),
                ];
            }
        };
    }
}
