<?php

declare(strict_types=1);

namespace App\Processes\Readers;

use App\Processes\Readers\Data\RegisteredKeyword;
use App\Profiles\Data\ProfileLanguageData;
use App\Profiles\Data\ScriptKeywordData;
use App\Profiles\Data\ScriptObjectData;
use App\Scripts\Data\ObjectDefinition;
use App\Scripts\Data\ScriptKeywordDefinition;
use App\Scripts\ScriptChecks;
use App\Scripts\ScriptKeywordRegistry;
use App\Scripts\ScriptObjectRegistry;
use App\Sessions\Contracts\ProfileLanguage as ProfileLanguageContract;

/**
 * Reads the script language from the registered keywords and objects, so a new keyword or object reaches every
 * editor with no change to the editor.
 */
final readonly class ProfileLanguage implements ProfileLanguageContract
{
    public function __construct(
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ScriptChecks $checker,
    ) {}

    public function language(): ProfileLanguageData
    {
        $keywords = array_values(array_filter(array_map(
            fn (RegisteredKeyword $keyword) => $this->keyword($keyword),
            $this->keywords->all(),
        )));

        $objects = array_map(
            fn (ObjectDefinition $object) => ScriptObjectData::fromDefinition(
                $object,
                $this->objects->isAvailable($object),
            ),
            $this->objects->all(),
        );

        return ProfileLanguageData::from([
            'keywords' => $keywords,
            'objects' => $objects,
            'catalogueDigest' => $this->checker->catalogueDigest(),
        ]);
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
}
