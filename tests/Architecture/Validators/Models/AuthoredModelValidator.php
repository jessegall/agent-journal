<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Deprecated\Records\Contracts\AuthoredModel;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Only a model implements AuthoredModel: each class of app and the domains that does is an Eloquent model.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AuthoredModelValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'authored-model:1';
    }

    public function collect(ParsedFile $file): array
    {
        return array_values(array_filter($file->classNames(), self::isAuthoredWithoutModel(...)));
    }

    public function message(): string
    {
        return 'Only a model implements AuthoredModel.';
    }

    private static function isAuthoredWithoutModel(string $class): bool
    {
        $isAuthored = ParsedFile::extendsType($class, AuthoredModel::class);

        return $isAuthored && ! ParsedFile::extendsType($class, Model::class);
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
                return [
                    new FixtureCase(
                        'a class that implements AuthoredModel without being a model is found',
                        ['tests/Deprecated/Fixtures/AuthoredModelValidator/NotAModel.php'],
                        ['Tests\Fixtures\AuthoredModelValidator\NotAModel'],
                    ),
                    new FixtureCase(
                        'a model that implements AuthoredModel is kept',
                        ['tests/Deprecated/Fixtures/AuthoredModelValidator/IsAModel.php'],
                        [],
                    ),
                ];
            }
        };
    }
}
