<?php

declare(strict_types=1);

/*
 * core's bundled test set is a fixture. It used to register everywhere
 * (`test.enabled` was a literal true), so ichava.com's production browser
 * listed "Test Icons Collection" beside the real packs (seen 2026-11-30).
 * It is on by default only where the fixtures are used.
 */
function testSetEnabledUnder(?string $appEnv, ?string $override = null): mixed
{
    $restore = ['APP_ENV' => getenv('APP_ENV'), 'ICHAVA_TEST_ICONS_ENABLED' => getenv('ICHAVA_TEST_ICONS_ENABLED')];
    $set = function (string $key, string|false|null $value): void {
        if ($value === null || $value === false) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);

            return;
        }
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    };

    $set('APP_ENV', $appEnv);
    $set('ICHAVA_TEST_ICONS_ENABLED', $override);

    try {
        return (require dirname(__DIR__, 2) . '/config/ichava-core.php')['test']['enabled'];
    } finally {
        foreach ($restore as $key => $value) {
            $set($key, $value);
        }
    }
}

it('registers the test set only under APP_ENV local or testing', function (string $env, bool $enabled): void {
    expect(testSetEnabledUnder($env))->toBe($enabled);
})->with([
    'local'      => ['local', true],
    'testing'    => ['testing', true],
    'production' => ['production', false],
    'staging'    => ['staging', false],
]);

it('lets ICHAVA_TEST_ICONS_ENABLED override the environment', function (): void {
    expect(testSetEnabledUnder('production', 'true'))->toBeTrue()
        ->and(testSetEnabledUnder('local', 'false'))->toBeFalse();
});
