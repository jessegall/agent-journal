<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Models\Support\HasUlidKey;
use App\Models\Support\JournalModel;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every concrete model of a Models folder is a journal model: it extends JournalModel, or, when it must extend another
 * Laravel base, uses HasUlidKey, so its key is always a ULID string. Each fault is the model's class name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class JournalModelValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'journal-model:1';
    }

    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain']);
    }

    public function collect(ParsedFile $file): array
    {
        $isModelFile = self::regexMatch('#/Models/#', $file->path) === 1;
        $isDomainOutsideCode = self::regexMatch('#/domain/[^/]+/(?!src/)#', $file->path) === 1;
        $names = $file->classNames();

        if (! $isModelFile || $isDomainOutsideCode || $names === [] || ! ParsedFile::isExistingClass($names[0])) {
            return [];
        }

        $model = ParsedFile::reflectionOf($names[0]);
        $isConcreteModel = ParsedFile::extendsType($names[0], Model::class) && $model->not()->isAbstract();
        $isJournalModel = ParsedFile::extendsType($names[0], JournalModel::class) || $model->uses(HasUlidKey::class);

        return $isConcreteModel && ! $isJournalModel ? [$names[0]] : [];
    }

    public function message(): string
    {
        return 'Extend App\Models\Support\JournalModel, or use HasUlidKey on a model that must extend another '
            .'Laravel base.';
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
                return [new FixtureCase('a model on eloquents base is named', ['tests/Deprecated/Fixtures/JournalModels'], ['Tests\Fixtures\JournalModels\Models\LooseRecord'])];
            }
        };
    }
}
