<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Records\Contracts\AuthoredModel;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * An AuthoredModel is always an Eloquent model: whatever implements it extends Model.
 */
final class AuthoredModelTest extends TestCase
{
    public function test_every_authored_model_is_an_eloquent_model(): void
    {
        $faults = [];

        foreach (DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]) as $file) {
            if (preg_match('/^namespace ([^;]+);/m', (string) file_get_contents($file), $namespace) !== 1) {
                continue;
            }

            $class = $namespace[1].'\\'.basename($file, '.php');

            if (Reflector::factory()->isSubclassOf($class, AuthoredModel::class)
                && ! Reflector::factory()->isSubclassOf($class, Model::class)) {
                $faults[] = $class;
            }
        }

        $this->assertNoResults($faults, 'Only a model implements AuthoredModel.');
    }
}
