<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

/**
 * The page object of a root and its child pages, such as a chat with its panels. Opening another root loads that page whole,
 * as the two have nothing in common; only the pages of the same root load what they add to each other. Leave it out for
 * records of which one is shown beside a list, such as a document: there the list stays and only the record changes.
 */
interface RootPageLayout {}
