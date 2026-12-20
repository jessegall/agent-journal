<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * The words the grammar learns from the whole code: its verbs, nouns, events and type names; the names test
 * also writes them to a file.
 */
final readonly class NameVocabulary
{
    /**
     * @param  array<string, true>  $verbs
     * @param  array<string, true>  $commandVerbs
     * @param  array<string, true>  $nouns
     * @param  array<string, true>  $sharedVerbs
     * @param  array<string, true>  $happenings
     * @param  array<string, true>  $typeNames
     */
    public function __construct(
        public array $verbs,
        public array $commandVerbs,
        public array $nouns,
        public array $sharedVerbs,
        public array $happenings,
        public array $typeNames,
    ) {}

    /**
     * @param  list<DeclaredName>  $names
     * @return self
     */
    public static function of(array $names): self
    {
        $types = array_filter($names, fn (DeclaredName $declared) => $declared->declarationType === 'class');
        $inflected = NameGrammar::inflectedVerbsOf($names);
        $verbs = [...NameGrammar::verbsOf($names, shouldIncludeActionClasses: true), ...$inflected];
        $commandVerbs = [...NameGrammar::verbsOf($names, shouldIncludeActionClasses: false), ...$inflected];
        $nouns = NameGrammar::nounsOf($names);
        $sharedVerbs = NameGrammar::sharedActionWordsOf($names);
        $happenings = NameGrammar::happeningsOf($names);
        $typeNames = array_fill_keys(array_map(fn (DeclaredName $declared) => $declared->name, $types), true);

        return new self(
            $verbs,
            $commandVerbs,
            $nouns,
            $sharedVerbs,
            $happenings,
            $typeNames,
        );
    }

    /**
     * @param  string  $path
     * @return void
     */
    public function writeTo(string $path): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0o755, true);
        }

        $words = array_map(fn (array $set) => array_map('strval', array_keys($set)), get_object_vars($this));

        file_put_contents($path, json_encode($words, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n");
    }
}
