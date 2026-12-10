<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Records\Contracts\AuthoredModel;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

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
}
