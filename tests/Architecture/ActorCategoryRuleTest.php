<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ActorCategoryScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * No code in app or a domain chooses behaviour by the kind of actor, calls a removed
 * identity-category function, or names a removed role or actor attribute. It asks an ability instead. That every
 * command declares Authorize or a trusted entry is kept by CommandFolderTest.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class ActorCategoryRuleTest extends TestCase
{
    private const string HOW_TO_FIX = 'Ask whether the actor may do the thing (an ability), never what kind it is.';

    private const string ACTOR_TYPE_RESULT = 'chooses behaviour by the stored type of an actor class';

    /**
     * Where a stored type stays allowed, each with why it chooses no behaviour; the list only shrinks.
     */
    private const array ALLOWED = [
        'app/Sharing/Enums/ShareAuditActor.php' => 'maps the kind of actor to the label an audit line shows',
        'app/Actors/Enums/ActorAbility.php' => 'maps each kind of actor to the abilities it holds',
    ];

    public function test_no_code_chooses_behaviour_by_the_type_of_actor(): void
    {
        $files = DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]);
        $judged = array_filter($files, self::isJudged(...));
        $results = ScanCache::findings(new ActorCategoryScan(), array_values($judged));

        $this->assertNoResults($results, self::HOW_TO_FIX);
    }

    public function test_the_scan_finds_a_choice_on_the_agent_type(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/ActorCategory/AgentOnlyGreeting.php';

        $results = ScanCache::findings(new ActorCategoryScan(), [$fixture]);

        $this->assertCount(1, $results);
        $this->assertStringContainsString(self::ACTOR_TYPE_RESULT, $results[0]);
    }

    public function test_the_scan_finds_predicates_that_choose_behaviour_and_leaves_identity_matching(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/ActorCategory/ActorChoices.php';
        $results = ScanCache::findings(new ActorCategoryScan(), [$fixture]);

        $this->assertSame(["{$fixture}:13", "{$fixture}:17", "{$fixture}:21", "{$fixture}:26"], self::locationsOf($results));
    }

    /**
     * Whether the file is judged: every file of the code but those allowed to choose by the type of actor.
     */
    private static function isJudged(string $path): bool
    {
        $relative = substr($path, strlen(base_path()) + 1);

        return ! array_key_exists($relative, self::ALLOWED);
    }
}
