<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Profiles\Script;

use App\Deprecated\Domains\ScriptCatalogue;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\ReflectedParameter;
use Domain\Profiles\Data\ProfileLanguageData;
use Domain\Scripts\Data\ScriptKeywordData;
use Domain\Scripts\Data\ScriptObjectData;
use Domain\Scripts\Dtos\ObjectDefinition;
use Domain\Scripts\Dtos\RegisteredKeyword;
use Domain\Scripts\Dtos\ScriptKeywordDefinition;
use Domain\Scripts\Support\ScriptKeywordRegistry;
use Domain\Scripts\Support\ScriptObjectRegistry;
use Domain\Scripts\Support\ScriptValidator;

/**
 * Reads the script language from the registered keywords and objects, so a new keyword or object reaches every
 * editor with no change to the editor.
 *
 * @deprecated
 */
final readonly class ProfileLanguage
{
    public function __construct(
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ScriptValidator $validator,
        private ScriptCatalogue $catalogue,
        private ReflectorFactory $reflectors,
    ) {}

    public function language(): ProfileLanguageData
    {
        $described = array_map(fn (RegisteredKeyword $keyword) => $this->keyword($keyword), $this->keywords->all());
        $describedKeywords = array_filter($described);
        $keywords = array_values($describedKeywords);

        $objects = array_map(fn (ObjectDefinition $object) => $this->objectDataOf($object), $this->objects->all());

        return ProfileLanguageData::from([
            'keywords' => $keywords,
            'objects' => $objects,
            'catalogueDigest' => $this->catalogueDigest(),
            'events' => array_map($this->catalogue->fieldsOf(...), $this->catalogue->eventTriggers()),
            'hooks' => array_map($this->catalogue->fieldsOf(...), $this->catalogue->hooks()),
            'commands' => array_map($this->argumentsOf(...), $this->catalogue->commands()),
        ]);
    }

    /**
     * The digest of the keywords and objects the language is read from; it changes when the language changes.
     */
    public function catalogueDigest(): string
    {
        return $this->validator->catalogueDigest();
    }

    /**
     * @param  class-string  $command
     * @return list<string>
     */
    private function argumentsOf(string $command): array
    {
        $class = $this->reflectors->make($command);
        $constructor = $class->constructor();

        if ($constructor->isEmpty()) {
            return [];
        }

        return array_map(fn (ReflectedParameter $parameter) => $parameter->name(), $constructor->get()->parameters());
    }

    private function keyword(RegisteredKeyword $registered): ScriptKeywordData|null
    {
        $definition = $registered->definition;

        if (! $this->isScriptKeywordDefinition($definition)) {
            return null;
        }

        $ports = $this->keywords->portsOf($definition);
        $isAvailable = $this->keywords->isAvailable($registered);

        return ScriptKeywordData::fromDefinition(
            $definition,
            $ports,
            $isAvailable,
        );
    }

    private function objectDataOf(ObjectDefinition $object): ScriptObjectData
    {
        return ScriptObjectData::fromDefinition($object, $this->objects->isAvailable($object));
    }

    /** @phpstan-assert-if-true ScriptKeywordDefinition $definition */
    private function isScriptKeywordDefinition(mixed $definition): bool
    {
        return $definition instanceof ScriptKeywordDefinition;
    }
}
