<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawTexts;

/**
 * Lines of a Dockerfile and the marker the builder replaces, which no person reads.
 */
final class DockerRecipe
{
    private const string BASE_MARKER = '{{ base }}';

    public function recipeOf(string $reference, string $folder): string
    {
        $stage = "FROM {$reference} AS part0\n";
        $copy = "COPY --from=part0 {$folder}/ {$folder}/\n";

        return $stage.$copy."USER agent\nWORKDIR /home/agent\n";
    }

    public function digestLine(string $recipe): string
    {
        return 'Dockerfile '.hash('sha256', $recipe);
    }
}
