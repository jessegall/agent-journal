<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignSubjects\Domain\Stables;

use App\Http\Screens\Attributes\Route;

#[Route('/stables/{stable}', 'stables.show')]
final class StablePage {}
