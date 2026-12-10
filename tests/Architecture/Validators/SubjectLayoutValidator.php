<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A subject split between app/<Type>/<Subject> and app/<Subject>/<Type>. Each file of app gives "type<TAB>Type<TAB>Subject"
 * when it sits under a type folder and "subject<TAB>Type<TAB>Subject" when it sits under a subject's type folder; the
 * findings are "Type<TAB>Subject" for each pair that has both.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class SubjectLayoutValidator extends ArchitectureValidator
{
    public const array TYPES = ['Contracts', 'Enums', 'Data', 'Values', 'Exceptions', 'Pipes', 'Support'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'subject-layout:1';
    }

    public function paths(): array
    {
        return [base_path('app')];
    }

    public function collect(ParsedFile $file): array
    {
        $parts = explode('/', substr($file->path, strlen(base_path()) + 1));

        if (count($parts) < 4 || $parts[0] !== 'app') {
            return [];
        }

        $facts = [];

        if (in_array($parts[1], self::TYPES, true)) {
            $facts[] = "type\t{$parts[1]}\t{$parts[2]}";
        }

        if (in_array($parts[2], self::TYPES, true)) {
            $facts[] = "subject\t{$parts[2]}\t{$parts[1]}";
        }

        return $facts;
    }

    public function validate(array $facts): array
    {
        $all = array_unique(array_merge([], ...array_values($facts)));
        $split = [];

        foreach ($all as $fact) {
            [$kind, $type, $subject] = explode("\t", $fact, 3);

            if ($kind === 'type' && in_array("subject\t{$type}\t{$subject}", $all, true)) {
                $split[] = "{$type}\t{$subject}";
            }
        }

        sort($split);

        return $split;
    }

    public function message(): string
    {
        return 'Move each split subject into app/<Subject>/<Type>, where the rest of its subject sits.';
    }

    // ----------[ Tests ]----------

    /**
     * Core is laid out by subject: a project-own class sits in app/<Subject>/<Type>, so no app-level
     * type folder keeps a subject folder the subject also holds, and commands live only in their subject's Commands folder.
     * Laravel's own folders are not judged here.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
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

            public function test_commands_live_only_in_their_subjects_commands_folder(): void
            {
                $this->assertDirectoryDoesNotExist(app_path('Commands'));
            }

            /**
             * The subjects that sit both in app/<Type> and in their own folder.
             *
             * @return list<string>
             */
            private function splitSubjectsOf(string $type): array
            {
                $findings = ArchitectureTester::findingsOf(SubjectLayoutValidator::class);
                $split = [];

                foreach ($findings as $finding) {
                    [$found, $subject] = explode("\t", $finding, 2);

                    if ($found === $type) {
                        $split[] = $subject;
                    }
                }

                return $split;
            }
        };
    }
}
