<?php

declare(strict_types=1);

namespace App\Processes\Readers;

use App\Processes\Readers\Dtos\RegisteredKeyword;
use App\Profiles\Data\ProfileLanguageData;
use App\Profiles\Data\ScriptKeywordData;
use App\Profiles\Data\ScriptObjectData;
use App\Scripts\Dtos\ObjectDefinition;
use App\Scripts\Dtos\ScriptKeywordDefinition;
use App\Scripts\ScriptCatalogue;
use App\Scripts\ScriptChecker;
use App\Scripts\ScriptKeywordRegistry;
use App\Scripts\ScriptObjectRegistry;
use App\Sessions\Contracts\ProfileLanguage as ProfileLanguageContract;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\ReflectedParameter;

/**
 * Reads the script language from the registered keywords and objects, so a new keyword or object reaches every
 * editor with no change to the editor.
 */
final readonly class ProfileLanguage implements ProfileLanguageContract
{
    public function __construct(
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ScriptChecker $checker,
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
            'catalogueDigest' => $this->checker->catalogueDigest(),
            'events' => array_map($this->catalogue->fieldsOf(...), $this->catalogue->eventTriggers()),
            'hooks' => array_map($this->catalogue->fieldsOf(...), $this->catalogue->hooks()),
            'commands' => array_map($this->argumentsOf(...), $this->catalogue->commands()),
        ]);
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

        if (! $definition instanceof ScriptKeywordDefinition) {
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
}
