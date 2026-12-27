<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Support\RepeatedWords;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepeatedWords::class)]
final class RepeatedWordsTest extends EngineTestCase
{
    /**
     * What the agent wrote before.
     */
    private const string ANSWER = <<<'TEXT'
        De upload loopt goed: 247 van de 343 producten staan al in Shopify. Ondertussen haal ik het veld uit de standaard,
        en de tests voegen het nu toe zoals een echte klant het zou krijgen.
        TEXT;

    public function test_the_same_in_another_order_is_a_repeat_in_another_language_too(): void
    {
        $text = 'Ondertussen haal ik het veld uit de standaard. De upload loopt goed, want 247 van de 343 producten staan '
            .'nu in Shopify, en de tests voegen het toe zoals een echte klant het krijgt.';

        $this->assertTrue(RepeatedWords::areIn($text, [self::ANSWER]));
    }

    public function test_news_about_the_same_subject_is_no_repeat(): void
    {
        $text = 'Alle 343 producten staan nu in Shopify en niets werd geweigerd. Een test liet zien dat de migratie alleen '
            .'maat en kleur kende, dus dat repareer ik eerst en daarna begin ik met de bestellingen van vorig jaar.';

        $this->assertFalse(RepeatedWords::areIn($text, [self::ANSWER]));
    }

    public function test_a_short_text_and_one_after_nothing_are_never_a_repeat(): void
    {
        $this->assertFalse(RepeatedWords::areIn('De upload loopt goed: 247 van de 343 producten.', [self::ANSWER]));
        $this->assertFalse(RepeatedWords::areIn(self::ANSWER, []));
    }
}
