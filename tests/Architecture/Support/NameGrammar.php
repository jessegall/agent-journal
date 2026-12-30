<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Generator;

/**
 * The naming rules, judged from the grammar of each name with the code's own action words, so no list of names is kept: an
 * object is a noun, an action starts with its action word, an event says what happened, and a yes-or-no answer reads as a
 * question. tools/refactoring/naming/forbidden-words.txt adds the words no name may hold.
 */
final class NameGrammar
{
    /**
     * The folders whose classes are actions, named with their action word first: steps, pipelines, commands, listeners and jobs.
     * A console command is named subject first, as it is typed (ReportMakeCommand for report make).
     * What only helps the actions of such a folder sits in its Support subfolder and is named as a noun.
     */
    public const string ACTION_FOLDERS = '#/(Pipes|Pipelines|(?<!Console/)Commands|Listeners|Jobs)/(?!(?:[^/]+/)?Support/)#';

    /**
     * The words that open a yes-or-no question.
     */
    public const array QUESTION_WORDS = [
        'is',
        'are',
        'has',
        'have',
        'can',
        'should',
        'must',
        'may',
        'does',
        'was',
        'were',
        'will',
        'needs',
        'did',
        'allows',
    ];

    /**
     * The words that make "to" and an action word a noun phrase of their own: how to fix, what to answer.
     */
    public const array INTERROGATIVE_WORDS = ['how', 'what', 'when', 'where', 'which', 'whom'];

    /**
     * The verbs that notify someone of something: their object is a happening, named as an event is.
     */
    public const array TELLING_VERBS = [
        'notify',
        'announce',
        'broadcast',
        'tell',
        'inform',
        'alert',
        'warn',
        'signal',
        'raise',
        'emit',
        'notice',
        'publish',
    ];

    public const array ROLE_SUFFIXES = ['command', 'handler', 'controller', 'request', 'job', 'listener', 'pipeline'];

    public const array IRREGULAR_PARTICIPLES = [
        'withdrawn',
        'drawn',
        'shown',
        'known',
        'grown',
        'thrown',
        'blown',
        'flown',
        'taken',
        'given',
        'written',
        'hidden',
        'broken',
        'chosen',
        'frozen',
        'spoken',
        'stolen',
        'forgotten',
        'gotten',
        'done',
        'gone',
        'seen',
        'begun',
        'run',
        'held',
        'kept',
        'sent',
        'lost',
        'found',
        'built',
        'left',
        'made',
        'paid',
        'read',
        'said',
        'sold',
        'told',
        'bought',
        'brought',
        'caught',
        'taught',
        'thought',
        'spent',
        'bound',
        'won',
        'shut',
        'set',
        'put',
        'cut',
        'hit',
        'let',
        'split',
    ];

    public const string PAST_FORM = '/(ed|en|wn|ne|ung|un|ound|ought|aught|ent|ept|eft|eld|old|ost|ade|aid|ead|ut|et|it|uck|ook|ew|ame)$/';

    /**
     * The verbs of the code, learned from its actions: those a command method or function starts with, and with
     * $shouldIncludeActionClasses also those an action class starts with. A test's support methods are left out, since a test may name a
     * step for its subject.
     *
     * @param  list<DeclaredName>  $names
     * @param  bool  $shouldIncludeActionClasses
     * @return array<string, true>
     */
    public static function verbsOf(array $names, bool $shouldIncludeActionClasses): array
    {
        $verbs = [];

        foreach ($names as $declared) {
            $isTest = preg_match('#Test\.php|tests/Support/#', $declared->location) === 1;

            $isCommand = $declared->role === 'action' && in_array($declared->declarationType, [
                'method',
                'function',
            ], true)
                && ! str_contains($declared->location, '.sh');

            $isActionClass = $shouldIncludeActionClasses && $declared->role === 'action' && $declared->declarationType === 'class';

            if (! $isTest && ($isCommand || $isActionClass)) {
                $verbs[$declared->firstWord()] = true;
            }
        }

        unset($verbs['']);

        return $verbs;
    }

    /**
     * The words the code also uses inflected as action words are (trusted, building), so an action word no command starts with yet is
     * still known: a word is an action word when a name holds it with -ed or -ing.
     *
     * @param  list<DeclaredName>  $names
     * @return array<string, true>
     */
    public static function inflectedVerbsOf(array $names): array
    {
        $verbs = [];

        // Most names stand in many places, and one of them is enough.
        foreach (array_column($names, null, 'name') as $declared) {
            foreach ($declared->words() as $word) {
                if (preg_match('/^(\w{2,}?)(e?d|ing)$/', $word, $match) === 1) {
                    $verbs[$match[1]] = true;
                    $verbs[$match[1].'e'] = true;
                    // A doubled last consonant is the spelling of the inflection: pinned, scanning.
                    $verbs[(string) preg_replace('/([b-df-hj-np-tv-z])\1$/', '$1', $match[1])] = true;
                }
            }
        }

        return $verbs;
    }

    /**
     * Each name that breaks a naming rule, as "type name (place): why", judged with the words of the whole code.
     *
     * @param  list<DeclaredName>  $names
     * @param  NameVocabulary  $vocabulary
     * @param  string  $forbiddenWordsFile
     * @param  array<string, list<string>>  $ownedWordFolders
     * @param  array<string, list<string>>  $freedWordFolders  word => the folders where it is free, in prose too
     * @return list<string>
     */
    public static function nameFaults(
        array $names,
        NameVocabulary $vocabulary,
        string $forbiddenWordsFile,
        array $ownedWordFolders = [],
        array $freedWordFolders = [],
    ): array {
        $forbiddenInProse = self::wordsForbiddenInProse($forbiddenWordsFile);
        $forbiddenInNames = self::wordsWithReasons($forbiddenWordsFile, 'name:');
        $forbidden = [...$forbiddenInProse, ...$forbiddenInNames];
        $allowedFolders = self::allowedWordFolders($forbiddenWordsFile);
        $allowedNames = array_intersect_key($ownedWordFolders, $forbiddenInNames);
        $allowedWords = array_diff_key($allowedNames, $forbiddenInProse);

        foreach (array_merge_recursive($allowedWords, $freedWordFolders) as $word => $folders) {
            $allowedFolders[$word] = [...($allowedFolders[$word] ?? []), ...$folders];
        }

        $caseAllowedFolders = array_merge_recursive($allowedFolders, $ownedWordFolders);
        $betterVerbs = self::betterVerbs($forbiddenWordsFile);
        $forbiddenInTypes = self::forbiddenTypeWords($forbiddenWordsFile);
        $segmentWords = self::segmentWords($forbiddenWordsFile);
        $verbs = $vocabulary->verbs;
        $commandVerbs = $vocabulary->commandVerbs;
        $nouns = $vocabulary->nouns;
        $sharedVerbs = $vocabulary->sharedVerbs;
        $happenings = $vocabulary->happenings;
        $typeNames = $vocabulary->typeNames;
        $faults = [];
        $faultless = [];

        foreach ($names as $declared) {
            $nameKey = "{$declared->declarationType} {$declared->role} {$declared->name}";

            if (isset($faultless[$nameKey])) {
                continue;
            }

            $reasons = array_filter([
                self::forbiddenWordFault(
                    $declared,
                    self::isTestSentence($declared) ? $forbiddenInProse : $forbidden,
                    $declared->declarationType === 'case' ? $caseAllowedFolders : $allowedFolders,
                ),
                self::typeWordFault($declared, $forbiddenInTypes),
                self::segmentWordFault($declared, $segmentWords),
                self::betterVerbFault($declared, $betterVerbs),
                // A test is named for its subject, which is judged itself: HandManagedSettingsToHostTest.
                isset($typeNames[preg_replace('/Test$/', '', $declared->name)]) && $declared->name !== preg_replace('/Test$/', '', $declared->name)
                    ? null : self::purposeFault($declared, $verbs, $nouns),
                self::actionClassFault($declared, $commandVerbs, $nouns, $sharedVerbs),
                self::eventFault($declared),
                self::stateFault($declared, $happenings),
                self::resolverFault($declared),
                self::participleOrderFault($declared, $verbs, $nouns, $happenings),
                self::commandMoodFault($declared, $verbs),
                self::questionFault($declared, $verbs),
                self::getterFault($declared),
                self::bareWordFault($declared),
                self::pluralTypeFault($declared),
                self::shellFunctionFault($declared, $verbs, $nouns),
            ]);

            // Where a local name stands counts only for a word some folders may hold; any other is right everywhere.
            if ($reasons === [] && self::isFreeLocalName($declared, $forbidden)) {
                $faultless[$nameKey] = true;
            }

            foreach ($reasons as $reason) {
                $faults[] = "{$declared->declarationType} {$declared->name} ({$declared->location}): {$reason}";
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * Whether the name is that of a variable or parameter and holds no word that only some folders may hold.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, string>  $forbidden
     * @return bool
     */
    private static function isFreeLocalName(DeclaredName $declared, array $forbidden): bool
    {
        return in_array($declared->declarationType, ['variable', 'parameter'], true)
            && ! self::holdsAnyOf($declared->words(), $forbidden);
    }

    /**
     * Whether one of the words of a name is on the list.
     *
     * @param  list<string>  $words
     * @param  array<string, string>  $listed  by the word
     * @return bool
     */
    private static function holdsAnyOf(array $words, array $listed): bool
    {
        return array_intersect_key(array_fill_keys($words, true), $listed) !== [];
    }

    /**
     * Whether the name is the sentence of a test, which is read as prose: a word refused only in names may stand in it.
     */
    private static function isTestSentence(DeclaredName $declared): bool
    {
        return str_contains($declared->name, '::test_');
    }

    /**
     * A name of several words holding a word that may only stand alone as a whole name, such as other.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, string>  $segmentWords
     * @return string|null
     */
    private static function segmentWordFault(DeclaredName $declared, array $segmentWords): string|null
    {
        $words = $declared->words();

        if (count($words) < 2 || ! self::holdsAnyOf($words, $segmentWords) || self::isTestSentence($declared)) {
            return null;
        }

        $held = array_values(array_filter($words, fn (string $word) => isset($segmentWords[$word])));

        return 'holds '.implode(', ', array_map(fn (string $word) => $segmentWords[$word], $held)).' as part of a longer name';
    }

    /**
     * A type name holding a word only type names may not hold.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, string>  $forbiddenInTypes
     * @return string|null
     */
    private static function typeWordFault(DeclaredName $declared, array $forbiddenInTypes): string|null
    {
        if (! in_array($declared->declarationType, ['class', 'trait', 'interface', 'enum'], true)) {
            return null;
        }

        $words = array_values(array_filter($declared->words(), fn (string $word) => isset($forbiddenInTypes[$word])));

        if ($words === []) {
            return null;
        }

        return 'holds the forbidden '.implode(', ', array_map(fn (string $word) => $forbiddenInTypes[$word], $words));
    }

    /**
     * @param  DeclaredName  $declared
     * @param  array<string, string>  $forbidden
     * @param  array<string, list<string>>  $allowedFolders  word => the folders, or with:<word> companions, that allow it
     * @return string|null
     */
    private static function forbiddenWordFault(DeclaredName $declared, array $forbidden, array $allowedFolders): string|null
    {
        if ($declared->role === 'override') {
            return null;
        }

        $nameWords = $declared->words();

        if (! self::holdsAnyOf($nameWords, $forbidden)) {
            return null;
        }

        $ownerName = (string) preg_replace('/^.*\\\\/', '', $declared->owner);
        $nameOwner = (string) preg_replace('/::.*$/', '', $declared->name);
        $fileName = pathinfo((string) preg_replace('/:\d+$/', '', $declared->location), PATHINFO_FILENAME);

        $companionWords = [
            ...$nameWords,
            ...NameWordSplitter::of($ownerName),
            ...NameWordSplitter::of($nameOwner),
            ...NameWordSplitter::of($fileName),
        ];

        $isAllowedBy = fn (string $location) => str_starts_with($location, 'with:')
            ? in_array(substr($location, strlen('with:')), $companionWords, true)
            : str_contains($declared->location, $location);

        $isForbiddenHere = fn (string $word) => isset($forbidden[$word])
            && ! array_any($allowedFolders[$word] ?? [], $isAllowedBy);

        $words = array_values(array_unique(array_filter($nameWords, $isForbiddenHere)));

        if ($words === []) {
            return null;
        }

        return 'holds the forbidden '.implode(', ', array_map(fn (string $word) => $forbidden[$word], $words));
    }

    /**
     * An action's action word that has a better coding word: report says notify.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, string>  $betterVerbs
     * @return string|null
     */
    private static function betterVerbFault(DeclaredName $declared, array $betterVerbs): string|null
    {
        if ($declared->role !== 'action') {
            return null;
        }

        $first = $declared->firstWord();

        if (isset($betterVerbs[$first])) {
            return "its verb {$first}: {$betterVerbs[$first]}";
        }

        return null;
    }

    /**
     * A name for what will be done with it ("step to run") instead of for what it is. An action, a question, a function
     * that starts with its own action word, a participle (failed to start), an interrogative (how to fix) and an action word phrase (reply
     * to message) may hold "to" and an action word.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $verbs
     * @param  array<string, true>  $nouns
     * @return string|null
     */
    private static function purposeFault(DeclaredName $declared, array $verbs, array $nouns): string|null
    {
        $words = $declared->words();
        $first = $words[0] ?? '';
        $isFunction = in_array($declared->declarationType, ['method', 'function'], true);

        if ($declared->role !== 'thing' || in_array($first, self::QUESTION_WORDS, true) || ($isFunction && isset($verbs[$first]))) {
            return null;
        }

        foreach ($words as $at => $word) {
            if ($word !== 'to' || $at === 0) {
                continue;
            }

            $before = $words[$at - 1] ?? '';
            $isState = preg_match('/(ed|ing)$/', $before) === 1;
            $isInterrogative = in_array($before, self::INTERROGATIVE_WORDS, true);
            // A name that opens with an action word says what it does when no type is named for its action word, or when what follows "to"
            // is a noun the code names a type for and a word naming the carrier comes after it: ReplyToMessageCall. One
            // that ends on that noun names what will be done with it (StepToRun).
            $after = $words[$at + 1] ?? '';
            $hasCarrier = isset($words[$at + 2]);
            $isVerbPhrase = $at === 1 && isset($verbs[$before]) && (! isset($nouns[$before]) || (isset($nouns[$after]) && $hasCarrier));
            // "from a to b" names a mapping between two values (fromRecordToType), not a purpose.
            $isMapping = in_array('from', array_slice($words, 0, $at), true);

            if (! $isState && ! $isInterrogative && ! $isVerbPhrase && ! $isMapping && isset($words[$at + 1], $verbs[$words[$at + 1]])) {
                return "named for what will be done with it ({$words[$at - 1]} to {$words[$at + 1]}): name what it is, "
                    .'a pending, active or waiting one, or its plain noun';
            }
        }

        return null;
    }

    /**
     * An action class (a step, pipeline, command, listener or job) starts with the action word of what it does, not with a noun
     * the code names a type for (ChatActivityRecorder is RecordChatActivity).
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $commandVerbs
     * @param  array<string, true>  $nouns
     * @param  array<string, true>  $sharedVerbs  first words several action classes share, which is an action word's evidence
     * @return string|null
     */
    private static function actionClassFault(DeclaredName $declared, array $commandVerbs, array $nouns, array $sharedVerbs): string|null
    {
        $first = $declared->firstWord();

        $isNoun = ! isset($commandVerbs[$first]) && ! isset($sharedVerbs[$first])
            && (isset($nouns[$first]) || isset($nouns[rtrim($first, 's')]));

        if ($declared->declarationType !== 'class' || $declared->role !== 'action' || ! $isNoun) {
            return null;
        }

        return "an action class starts with its verb, and {$first} is a noun the code names types for";
    }

    /**
     * The first words two or more action classes start with (CastConstructorValues, CastPropertyValues): a word that
     * several actions open with is their action word.
     *
     * @param  list<DeclaredName>  $names
     * @return array<string, true>
     */
    public static function sharedActionWordsOf(array $names): array
    {
        $counts = [];

        foreach ($names as $declared) {
            $isInActionFolder = preg_match(self::ACTION_FOLDERS, $declared->location) === 1 && ! str_ends_with($declared->name, 'Test');

            if ($declared->declarationType === 'class' && $isInActionFolder) {
                $first = $declared->firstWord();

                $counts[$first] = ($counts[$first] ?? 0) + 1;
            }
        }

        return array_fill_keys(array_keys(array_filter($counts, fn (int $count) => $count > 1)), true);
    }

    /**
     * The nouns of the code: the last word of every type it declares (a PendingStep makes step a noun).
     *
     * @param  list<DeclaredName>  $names
     * @return array<string, true>
     */
    public static function nounsOf(array $names): array
    {
        $nouns = [];

        foreach ($names as $declared) {
            if (in_array($declared->declarationType, [
                'class',
                'interface',
                'enum',
                'trait',
                'type',
                'component',
            ], true)) {
                $words = $declared->words();

                $nouns[(string) end($words)] = true;
            }
        }

        return $nouns;
    }

    /**
     * An event (a class of an event contract) says what happened: a word after its subject is a past form
     * (StopRequested, AccountHeldForMaintenance).
     */
    private static function eventFault(DeclaredName $declared): string|null
    {
        if ($declared->role !== 'event') {
            return null;
        }

        $laterWords = array_slice($declared->words(), 1);

        if (array_any($laterWords, fn (string $word) => preg_match(self::PAST_FORM, $word) === 1)) {
            return null;
        }

        return 'an event says what happened, and no word of it is a past form';
    }

    /**
     * A state says with the plain action word what the agent is to do (ReadMessageState), never with the gerund
     * (ReadingMessageState); an -ing word is fine where it names the subject of an event (ClosingWordsOffered).
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $happenings
     * @return string|null
     */
    private static function stateFault(DeclaredName $declared, array $happenings): string|null
    {
        $first = $declared->firstWord();

        $isGerundState = $declared->role === 'state' && str_ends_with($first, 'ing');

        if ($isGerundState && ! self::namesEventSubject($declared, $happenings)) {
            return "a state says what the agent is to do with the plain verb, not {$first}";
        }

        if ($declared->declarationType === 'enum' && str_ends_with($declared->name, 'State')) {
            return 'an enum of where something stands is named Status: State names an agent state';
        }

        return null;
    }

    /**
     * Whether the name but its last word is the subject of an event of the code.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $happenings
     * @return bool
     */
    private static function namesEventSubject(DeclaredName $declared, array $happenings): bool
    {
        $subject = implode(' ', array_slice($declared->words(), 0, -1));

        return array_any(array_keys($happenings), str_starts_with(?, "{$subject} "));
    }

    /**
     * A resolver is named for the value it resolves (SkillReaderResolver, TaskReaderResolver), never for how the page
     * stands when it runs (ShownSkillResolver, OpenTaskResolver).
     */
    private static function resolverFault(DeclaredName $declared): string|null
    {
        if (! str_ends_with($declared->name, 'Resolver')) {
            return null;
        }

        $first = $declared->firstWord();

        $stateWords = ['shown', 'chosen', 'asked', 'open', 'own', 'selected'];

        if (in_array($first, $stateWords, true)) {
            return "a resolver is named for the value it resolves, not for a state of the page ({$first})";
        }

        return null;
    }

    /**
     * A name that holds an action word and a happening names the happening as an event is named: its subject, then its participle
     * (NotifyReceiptsWithdrawn), never the participle between (NotifyWithdrawnReceipts), when its action word notifies someone or the
     * pair is an event of the code.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $verbs
     * @param  array<string, true>  $nouns
     * @param  array<string, true>  $happenings  the events of the code, as their words joined by spaces
     * @return string|null
     */
    private static function participleOrderFault(DeclaredName $declared, array $verbs, array $nouns, array $happenings): string|null
    {
        if ($declared->role !== 'action' || preg_match('/(^|::)test/i', $declared->name) === 1) {
            return null;
        }

        $words = $declared->words();

        [$verb, $participle] = [$words[0] ?? '', $words[1] ?? ''];

        if (! isset($verbs[$verb]) || ! self::isParticiple($participle, $verbs)) {
            return null;
        }

        // a role word at the end (NotifyStoppedHandler) belongs to the class, not to the happening
        $happenedTo = array_slice($words, 2);

        while ($happenedTo !== [] && in_array(array_last($happenedTo), self::ROLE_SUFFIXES, true)) {
            array_pop($happenedTo);
        }

        // the happening already stands last (NotifyPipedCommandsRefused, BroadcastDockedSourceChange): the participle
        // before it says which one; a participle the code names a type for (run), and that no event ends with, is a noun
        $last = (string) array_last($happenedTo);
        $isHappeningLast = self::isParticiple($last, $verbs) || preg_match('/(tion|sion|ment|ance|ence|ure|change)$/', $last) === 1;

        if ($happenedTo === [] || $isHappeningLast) {
            return null;
        }

        if (isset($nouns[$participle])
            && ! array_any(array_keys($happenings), str_ends_with(?, " {$participle}"))) {
            return null;
        }

        // a participle before its noun says which one (restart changed mounts) unless the name notifies of a happening: its
        // action word notifies someone (notify, announce), or the noun with its participle is an event of the code (BookShelved)
        $isHappening = in_array($verb, self::TELLING_VERBS, true) || isset($happenings[implode(' ', [
            ...$happenedTo,
            $participle,
        ])]);

        if (! $isHappening) {
            return null;
        }

        $reordered = implode(' ', [$verb, ...$happenedTo, $participle]);

        return "names what happened with the participle before its thing ({$verb} {$participle} ".implode(' ', $happenedTo)
            ."): the thing comes first, then what happened to it ({$reordered})";
    }

    /**
     * The events the code declares, each as its words joined by spaces (book shelved).
     *
     * @param  list<DeclaredName>  $names
     * @return array<string, true>
     */
    public static function happeningsOf(array $names): array
    {
        $events = array_filter($names, fn (DeclaredName $declared) => $declared->role === 'event');

        return array_fill_keys(array_map(fn (DeclaredName $declared) => implode(' ', $declared->words()), $events), true);
    }

    /**
     * Whether a word is an action word's past participle: a known action word with -ed (cancelled and the like are listed), never a word
     * that only ends that way (speed, need).
     *
     * @param  string  $word
     * @param  array<string, true>  $verbs
     * @return bool
     */
    private static function isParticiple(string $word, array $verbs): bool
    {
        $stems = [substr($word, 0, -2), substr($word, 0, -1), substr($word, 0, -3), preg_replace('/ied$/', 'y', $word)];

        $isRegular = str_ends_with($word, 'ed') && array_any($stems, fn (string|null $stem = null) => $stem !== null && $stem !== '' && isset($verbs[$stem]));

        return $isRegular || in_array($word, self::IRREGULAR_PARTICIPLES, true);
    }

    /**
     * A command (a method or function that returns nothing) is imperative: close, not closes.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $verbs
     * @return string|null
     */
    private static function commandMoodFault(DeclaredName $declared, array $verbs): string|null
    {
        if ($declared->role !== 'action' || ! in_array($declared->declarationType, ['method', 'function'], true)) {
            return null;
        }

        $first = $declared->firstWord();
        $stem = in_array($first, self::QUESTION_WORDS, true) ? null : self::stemOfThirdPerson($first, $verbs);

        if ($stem !== null) {
            return "a command is imperative: {$stem}, not {$first}";
        }

        return null;
    }

    /**
     * A yes-or-no answer reads as a question: is, has, can and the like first, or an action word in its third person (allows,
     * contains), which a first word ending in a single s is taken to be. A method that starts with an action word is a command
     * that answers whether it did its work.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $verbs
     * @return string|null
     */
    private static function questionFault(DeclaredName $declared, array $verbs): string|null
    {
        if ($declared->role !== 'question') {
            return null;
        }

        $first = $declared->firstWord();

        $isThirdPerson = self::stemOfThirdPerson($first, $verbs) !== null || preg_match('/[^s]s$/', $first) === 1;
        // A method that starts with an action word acts and answers whether it did (claim, insertIfMissing): a command, not a question.
        $isCommand = in_array($declared->declarationType, ['method', 'function'], true) && isset($verbs[$first]);
        // boolean() reads a value as a boolean, as string() and integer() read their own types: a typed accessor.
        $isTypedAccessor = $declared->declarationType === 'method' && $declared->words() === ['boolean'];

        if (in_array($first, self::QUESTION_WORDS, true) || $isThirdPerson || $isCommand || $isTypedAccessor) {
            return null;
        }

        return "a yes or no answer reads as a question (is, has, can, or a verb such as allows), and {$first} does not";
    }

    /**
     * A class, interface or enum names one item, never a group: the value it holds (ScopeSource) or the role it plays
     * (ScopeSourceValidator, ResolverRegistry), so its last word is never plural; options, settings and
     * filters name one set of choices and are kept, and so is a domain's API, which has the name of its domain. A format is
     * named for the records a find gives. A test is judged by its subject, and a trait or an attribute keeps an action word
     * name.
     */
    private static function pluralTypeFault(DeclaredName $declared): string|null
    {
        $isType = in_array($declared->declarationType, ['class', 'interface', 'enum'], true);

        $isFormat = $declared->role === 'format';

        if (! $isType || $isFormat || str_contains($declared->location, '/Attributes/') || str_ends_with($declared->name, 'Test')) {
            return null;
        }

        $words = $declared->words();
        $last = strtolower((string) end($words));
        $endsSingular = preg_match('/(ss|us|is)$/', $last) === 1;
        $namesChoices = in_array($last, ['options', 'settings', 'filters'], true);

        $isDomainApi = preg_match('#/(\w+)/src/Contracts/\1\.php#', $declared->location) === 1;

        if (! str_ends_with($last, 's') || $endsSingular || $namesChoices || $isDomainApi) {
            return null;
        }

        return "a type names one thing: the thing it holds or the role it plays (a validator, a registry), never a plural ({$last})";
    }

    /**
     * A value is named for what it holds: a variable, parameter or property is never only a word like by, which says how
     * it relates and not who or what it is.
     */
    private static function bareWordFault(DeclaredName $declared): string|null
    {
        if (! in_array($declared->declarationType, ['variable', 'parameter', 'property'], true)) {
            return null;
        }

        $bareWords = ['by' => 'name who it is, such as dispatcher'];
        $word = strtolower(ltrim((string) preg_replace('/^.*::/', '', $declared->name), '$'));

        if (isset($bareWords[$word])) {
            return "is only the word {$word}: {$bareWords[$word]}";
        }

        return null;
    }

    /**
     * A method that answers is named for its answer, never get first; a name a vendor type gives (a cast's get, an
     * iterator's getIterator) is kept, and so is get alone.
     */
    private static function getterFault(DeclaredName $declared): string|null
    {
        $isFunction = in_array($declared->declarationType, ['method', 'function'], true);

        if (! $isFunction || $declared->role === 'override') {
            return null;
        }

        // getKey is Laravel's word for a model's key, which the Actor contract keeps.
        if ($declared->words() === ['get', 'key']) {
            return null;
        }

        // The relation API a tool writes for every model reads a related record with get<Record> (relation-api).
        if (str_contains($declared->location, '/Concerns/Api/')) {
            return null;
        }

        $words = $declared->words();

        if (count($words) > 1 && $words[0] === 'get') {
            return 'named for its answer, never get first';
        }

        return null;
    }

    /**
     * A shell function is a step named verb_noun, or a question (is_archived); main is the script's entry. A
     * function that carries out an action of a screen is named after it (action_choose_server). A first word the code
     * knows as a noun or a past form (schema_changed) and not as an action word is refused.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, true>  $verbs
     * @param  array<string, true>  $nouns
     * @return string|null
     */
    private static function shellFunctionFault(DeclaredName $declared, array $verbs, array $nouns): string|null
    {
        $isShellFunction = $declared->declarationType === 'function' && str_contains($declared->location, '.sh');

        if (! $isShellFunction || $declared->name === 'main' || str_starts_with($declared->name, 'action_')) {
            return null;
        }

        $first = $declared->firstWord();
        $isVerb = isset($verbs[$first]) || in_array($first, self::QUESTION_WORDS, true);
        $isNoun = isset($nouns[$first]) || isset($nouns[rtrim($first, 's')]) || preg_match('/(ed|ing)$/', $first) === 1;

        if ($isVerb || ! $isNoun) {
            return null;
        }

        return "a shell function is verb_noun, and {$first} is no verb";
    }

    /**
     * The action word a word is the third person of (allows of allow, closes of close, carries of carry), or null when it is none.
     *
     * @param  string  $word
     * @param  array<string, true>  $verbs
     * @return string|null
     */
    private static function stemOfThirdPerson(string $word, array $verbs): string|null
    {
        $stems = array_filter([
            str_ends_with($word, 'ies') ? substr($word, 0, -3).'y' : null,
            str_ends_with($word, 's') && ! str_ends_with($word, 'ss') ? substr($word, 0, -1) : null,
            str_ends_with($word, 'es') ? substr($word, 0, -2) : null,
        ]);

        foreach ($stems as $stem) {
            if (isset($verbs[$stem])) {
                return $stem;
            }
        }

        return null;
    }

    /**
     * The words refused everywhere, also in a sentence: one to a line without a prefix, before a tab and the reason. A
     * line starting with # is a comment.
     *
     * @param  string  $file
     * @return array<string, string> word => the word with why it is forbidden
     */
    private static function wordsForbiddenInProse(string $file): array
    {
        $words = [];

        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (preg_match('/^(#|[a-z]+:)/', $line) !== 1) {
                [$word, $why] = explode("\t", $line, 2) + [1 => ''];

                $words[strtolower(trim($word))] = trim($word).($why === '' ? '' : " ({$why})");
            }
        }

        return $words;
    }

    /**
     * Where a forbidden word is allowed, on its lines that start with allow:: a folder, such as allow:answer
     * domain/Questions/ for the questions domain, or with:<word> for a name, a member of a class or a name in a file
     * that also holds that word, such as allow:answer with:question for AnswerQuestionController and QuestionEntryData::$answer.
     *
     * @param  string  $file
     * @return array<string, list<string>> word => folders
     */
    private static function allowedWordFolders(string $file): array
    {
        $folders = [];

        foreach (self::prefixedLines($file, 'allow:', ' ') as $word => $folder) {
            $folders[strtolower($word)][] = trim($folder);
        }

        return $folders;
    }

    /**
     * The words no class, trait, interface or enum name may hold, on the lines of forbidden-words.txt that start with
     * type:; methods, properties and variables keep them.
     *
     * @param  string  $file
     * @return array<string, string> word => the word with why it is forbidden
     */
    private static function forbiddenTypeWords(string $file): array
    {
        return self::wordsWithReasons($file, 'type:');
    }

    /**
     * The words that may stand alone as a name but never as one word of a longer one, on the lines of
     * forbidden-words.txt that start with part:.
     *
     * @param  string  $file
     * @return array<string, string> word => the word with why
     */
    private static function segmentWords(string $file): array
    {
        return self::wordsWithReasons($file, 'part:');
    }

    /**
     * The action words forbidden-words.txt names a better word for, on its lines that start with the better-word prefix.
     *
     * @param  string  $file
     * @return array<string, string> verb => why, with the better word
     */
    private static function betterVerbs(string $file): array
    {
        $verbs = [];

        foreach (self::prefixedLines($file, 'verb:', "\t") as $verb => $why) {
            $verbs[strtolower($verb)] = trim($why);
        }

        return $verbs;
    }

    /**
     * The words on the lines of the file that start with the prefix, each with why, after a tab, in brackets.
     *
     * @param  string  $file
     * @param  string  $prefix
     * @return array<string, string> word => the word with why
     */
    private static function wordsWithReasons(string $file, string $prefix): array
    {
        $words = [];

        foreach (self::prefixedLines($file, $prefix, "\t") as $word => $why) {
            $reason = $why === '' ? '' : " ({$why})";

            $words[strtolower($word)] = $word.$reason;
        }

        return $words;
    }

    /**
     * The lines of the file that start with the prefix, each as its trimmed word and what follows the separator.
     *
     * @param  string  $file
     * @param  string  $prefix
     * @param  non-empty-string  $separator
     * @return Generator<string, string> word => the rest of its line
     */
    private static function prefixedLines(string $file, string $prefix, string $separator): Generator
    {
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (str_starts_with($line, $prefix)) {
                $entry = substr($line, strlen($prefix));
                [$word, $rest] = explode($separator, $entry, 2) + [1 => ''];

                yield trim($word) => $rest;
            }
        }
    }
}
