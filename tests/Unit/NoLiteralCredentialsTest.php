<?php

declare(strict_types=1);

use Simtabi\Laranail\Package\Tools\Testing\AssertsNoLiteralCredentials;

/*
 * Secret scanning cannot tell a test password from a leaked one, and reports both. Tests take
 * their credentials from TestCredentials at run time; this fails on any literal left behind.
 * The floor is the suite's size on 2026-11-30 (170 PHP files under tests/) less some headroom,
 * so a scan that stops matching fails instead of passing over nothing.
 */
uses(AssertsNoLiteralCredentials::class);

it('keeps literal credentials out of the tests', function (): void {
    $this->assertNoLiteralCredentialsIn(dirname(__DIR__), minFiles: 150);
    expect(true)->toBeTrue();
});

it('names every generated credential with a single word', function (): void {
    $this->assertCredentialPurposesAreWordsIn(dirname(__DIR__), minFiles: 150);
    expect(true)->toBeTrue();
});
