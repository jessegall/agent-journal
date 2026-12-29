<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\Concerns\ComesShipped;
use App\Engine\Domains\Dto\ShippedVersion;
use App\Engine\Domains\Exceptions\ShippedRefused;
use App\Engine\Domains\ShippedText;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\Engine\Fixtures\ShippedSign;
use Tests\Engine\Fixtures\ShippedSignPolicy;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ComesShipped::class)]
final class ComesShippedTest extends EngineTestCase
{
    use SeedsAccounts;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Relation::morphMap(['engine_sign' => ShippedSign::class]);

        Schema::create('engine_signs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->text('words');
            $table->boolean('is_lit');
            $table->jsonb('days');
            $table->string('shipped_key')->nullable();
            $table->jsonb('shipped_digests');
            $table->jsonb('offered_digests');
            $table->jsonb('changed_parts');
            $table->jsonb('replaced_parts');
            $table->timestampTz('removed_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function test_a_record_nobody_changed_follows_the_update(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));

        $this->assertTrue($sign->isBehindShipped(self::version('Welcome')));

        $sign->takeUpdate(self::version('Welcome'));

        $this->assertSame('Welcome', $this->stored($sign)->words);
        $this->assertSame([], $this->stored($sign)->changedParts());
        $this->assertFalse($this->stored($sign)->isBehindShipped(self::version('Welcome')));
    }

    public function test_a_changed_part_stays_and_the_other_parts_follow(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));
        $sign->write($this->actor(), 'Mine');

        $sign->takeUpdate(self::version('Open', isLit: true));

        $this->assertSame('Mine', $this->stored($sign)->words);
        $this->assertTrue($this->stored($sign)->is_lit);
        $this->assertSame(['words'], $this->stored($sign)->changedParts());
        $this->assertSame([], $this->stored($sign)->partsWithNewVersion());
        $this->assertSame([$sign->id], ShippedSign::query()->changedFromShipped()->pluck('id')->all());
    }

    public function test_a_newer_version_of_a_changed_part_is_told_once_after_keeping_ones_own(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));
        $sign->write($this->actor(), 'Mine');

        $sign->takeUpdate(self::version('Welcome'));

        $this->assertSame(['words'], $this->stored($sign)->partsWithNewVersion());

        $sign->keepOwnParts(['words']);
        $sign->save();
        $sign->takeUpdate(self::version('Welcome'));

        $this->assertSame([], $this->stored($sign)->partsWithNewVersion());
        $this->assertSame(['words'], $this->stored($sign)->changedParts());

        $sign->takeUpdate(self::version('Hello'));

        $this->assertSame(['words'], $this->stored($sign)->partsWithNewVersion());
    }

    public function test_a_change_made_before_an_update_was_taken_over_stays(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));

        $this->forgetWhatWasShipped($sign);
        $sign->write($this->actor(), 'Mine');
        $sign->takeUpdate(self::version('Welcome'));

        $this->assertSame('Mine', $this->stored($sign)->words);
        $this->assertSame(['words'], $this->stored($sign)->partsWithNewVersion());
    }

    public function test_reset_gives_the_shipped_text_and_can_be_taken_back(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));
        $sign->write($this->actor(), 'Mine');

        $sign->resetToShipped(self::version('Welcome'), $sign->changedParts());
        $sign->save();

        $this->assertSame('Welcome', $this->stored($sign)->words);
        $this->assertSame([], $this->stored($sign)->changedParts());
        $this->assertSame(['words'], $this->stored($sign)->replacedParts());

        $sign->takeBackReplaced();
        $sign->save();

        $this->assertSame('Mine', $this->stored($sign)->words);
        $this->assertSame(['words'], $this->stored($sign)->changedParts());
        $this->assertSame([], $this->stored($sign)->replacedParts());
    }

    public function test_the_order_the_database_gives_keys_in_changes_nothing(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));

        $stored = $this->stored($sign);

        $this->assertFalse($stored->isBehindShipped(self::version('Open')));
        $this->assertSame([], $stored->changedParts());
    }

    public function test_what_a_user_deleted_stays_away_after_an_update(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));

        $this->actor();
        $sign->remove();

        $this->assertSame(0, ShippedSign::query()->count());
        $this->assertSame(1, ShippedSign::query()->withRemoved()->shippedAs('sign')->count());
        $this->assertSame([$sign->id], ShippedSign::query()->removed()->pluck('id')->all());

        $sign->takeUpdate(self::version('Welcome'));

        $this->assertSame(0, ShippedSign::query()->count());

        $sign->bringBack($this->actor());

        $this->assertSame(1, ShippedSign::query()->count());
    }

    public function test_only_a_changed_or_deleted_record_is_kept_when_the_journal_stops_shipping_it(): void
    {
        $unchanged = ShippedSign::createShipped(self::version('Open'));
        $changed = ShippedSign::createShipped(self::version('Open'));
        $changed->write($this->actor(), 'Mine');

        $this->assertFalse($unchanged->staysWhenUnshipped());
        $this->assertTrue($changed->staysWhenUnshipped());
        $this->assertSame([$unchanged->id], ShippedSign::query()->unchanged()->pluck('id')->all());
    }

    public function test_an_agent_changes_nothing_shipped(): void
    {
        $sign = ShippedSign::createShipped(self::version('Open'));
        $user = $this->actor();
        $agent = $this->agentActor();
        $policy = $this->app->make(ShippedSignPolicy::class);

        $this->assertTrue($policy->update($user, $sign)->allowed());
        $this->assertFalse($policy->update($agent, $sign)->allowed());
        $this->assertFalse($policy->delete($agent, $sign)->allowed());

        $this->expectException(ShippedRefused::class);

        $sign->write($agent, 'Mine');
    }

    /**
     * Takes away what the sign wrote down as shipped.
     */
    #[WritesRecords('a record of before updates were taken over has no digests, and no command makes one')]
    private function forgetWhatWasShipped(ShippedSign $sign): void
    {
        $sign->forceFill(['shipped_digests' => [], 'offered_digests' => []])->save();
    }

    /**
     * The sign as a version ships it, with the words and whether it is lit.
     */
    private static function version(string $words, bool $isLit = false): ShippedVersion
    {
        return new ShippedVersion('sign', [
            'words' => $words,
            'is_lit' => ShippedText::of($isLit),
            'days' => ShippedText::of([
                'saturday' => true,
                'sunday' => false,
            ]),
        ]);
    }

    /**
     * The sign as the database holds it.
     */
    private function stored(ShippedSign $sign): ShippedSign
    {
        return ShippedSign::query()->findOrFail($sign->id);
    }
}
