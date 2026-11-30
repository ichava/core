<?php

declare(strict_types=1);

/*
 * PHPStan bootstrap: registers laranail/db-tools' query-builder macros
 * (whereLiteralLike, orWhereLiteralLike, whereJsonArrayLiteralLike,
 * orWhereJsonArrayLiteralLike) the way IchavaServiceProvider does at boot,
 * so Larastan's macro extension knows them. Without it, Larastan only accepted
 * `whereLiteralLike` by reading it as a dynamic `where{Column}` call and
 * rejected the `or…` forms (3 errors in Models/Icon.php, 2026-11-30).
 */

use Simtabi\Laranail\DbTools\Query\PortableQuery;

PortableQuery::register();
