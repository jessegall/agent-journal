<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

/**
 * A child screen that opens under the tab of the sibling with its key, such as what shows before a record exists, so it
 * gets no tab of its own.
 */
interface SharedTab extends ChildScreen {}
