<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Support\InteractionFinder;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InteractionFinder::class)]
final class InteractionFinderTest extends EngineTestCase
{
    #[TestWith(['<script>document.title = "a"</script>'])]
    #[TestWith(['<div onclick="go()">Go</div>'])]
    #[TestWith(['<svg><rect onmouseover="go()"/></svg>'])]
    #[TestWith(['<input type="text">'])]
    #[TestWith(['<select><option>a</option></select>'])]
    #[TestWith(['<textarea></textarea>'])]
    #[TestWith(['<details><summary>More</summary>a</details>'])]
    #[TestWith(['<button data-screen="done">Pay</button>'])]
    #[TestWith(['<a href="#terms">Terms</a>'])]
    #[TestWith(['<a href="screen:done"><div>Row</div></a>'])]
    #[TestWith(['<a href="artifact:01arz3ndektsv4rrffq69g5fav">Desk</a>'])]
    public function test_each_kind_of_interaction_is_found(string $html): void
    {
        $this->assertTrue($this->finder()->isInScreen($html, others: ['done']));
    }

    #[TestWith(['<style>a:hover{color:red}</style><a>Home</a><button>Save</button><h1 id="terms">Terms</h1>'])]
    #[TestWith(['<a href="https://far.example">Away</a><a href="#">Top</a>'])]
    #[TestWith(['<button data-screen="gone">Pay</button>'])]
    #[TestWith(['<script type="module">1</script><script src="a.js"></script><script> </script>'])]
    #[TestWith(['<input type="password">'])]
    public function test_a_screen_that_only_looks_has_none(string $html): void
    {
        $this->assertFalse($this->finder()->isInScreen($html, others: ['done']));
    }

    public function test_what_a_part_of_the_screen_holds_counts(): void
    {
        $screen = '<journal-part src="form"></journal-part>';

        $this->assertTrue($this->finder()->isInScreen($screen, ['form' => '<input type="text">']));
        $this->assertFalse($this->finder()->isInScreen($screen, ['form' => '<p>Name</p>']));
    }

    private function finder(): InteractionFinder
    {
        return $this->app->make(InteractionFinder::class);
    }
}
