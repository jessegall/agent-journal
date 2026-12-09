<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Core is laid out by subject: a project-own class sits in app/<Subject>/<Type>, so no app-level
 * type folder keeps a subject folder the subject also holds, and commands live only in their subject's Commands folder.
 * Laravel's own folders are not judged here.
 */
final class SubjectLayoutTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function types(): array
    {
        return [
            'contracts' => ['Contracts'],
            'enums' => ['Enums'],
            'data' => ['Data'],
            'values' => ['Values'],
            'exceptions' => ['Exceptions'],
            'pipes' => ['Pipes'],
            'support' => ['Support'],
        ];
    }

    #[DataProvider('types')]
    public function test_no_subject_is_split_between_its_folder_and_a_type_folder(string $type): void
    {
        $split = array_values(array_filter(
            array_map(basename(...), DomainFileReader::foldersMatching(app_path("{$type}/*"))),
            fn (string $subject) => is_dir(app_path("{$subject}/{$type}")),
        ));

        $this->assertNoResults($split, "Move these into app/<Subject>/{$type}, where the rest of their subject sits.");
    }

    public function test_commands_live_only_in_their_subjects_commands_folder(): void
    {
        $this->assertDirectoryDoesNotExist(app_path('Commands'));
    }
}
