<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Contracts;

use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Scripting\KeywordSyntax;
use App\Engine\Scripting\ScriptNode;

/**
 * A word of the script language: how it is written and the node it becomes.
 */
interface ScriptKeyword
{
    /**
     * The word or words, such as IF.
     */
    public static function words(): string;

    /**
     * What follows the word: a text, a condition, a name, the statements of a block.
     */
    public function syntax(): KeywordSyntax;

    /**
     * The types of actor the word has a meaning for; every type when it names none.
     *
     * @return list<class-string<ActorType>>
     */
    public function recipients(): array;

    /**
     * The class of the node the word becomes.
     *
     * @return class-string<ScriptNode>
     */
    public function node(): string;

    /**
     * What the word does, in one sentence for the writer of a script.
     */
    public function help(): string;
}
