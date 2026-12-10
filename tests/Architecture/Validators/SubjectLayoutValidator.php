<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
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
}
