<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A model, an enum or an attribute sits in the folder of its subject or kind, such as app/Messages/Models/Message.php,
 * app/Accounts/Enums/AccountStatus.php or app/Bus/Attributes/Authorize.php, never directly in app/Models, app/Enums
 * or app/Attributes.
 */
final class SubjectFoldersTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function folders(): array
    {
        return [
            'models' => ['Models'],
            'enums' => ['Enums'],
            'attributes' => ['Attributes'],
        ];
    }

    #[DataProvider('folders')]
    public function test_nothing_sits_directly_in_the_folder(string $folder): void
    {
        $loose = array_map(basename(...), DomainFileReader::pathsMatching(app_path("{$folder}/*.php")));

        $this->assertNoResults($loose);
    }
}
