<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Composer\Semver\VersionParser;
use Illuminate\Filesystem\Filesystem;
use Laravel\Boost\Install\GuidelineComposer;
use Laravel\Boost\Install\GuidelineConfig;
use Laravel\Boost\Install\SkillComposer;

const BOOST_PACKAGE = 'pharaonic/laravel-api-versioning';

// Laravel Boost is a development dependency. On this line every install,
// lowest included, resolves Boost 2, which discovers the guideline and the
// skill; the skips only guard against a Boost without third-party resources.
// The fixture is an application that requires the package, has it in vendor/
// and has an app/ directory, as Boost expects.
beforeEach(function () {
    if (! class_exists(GuidelineComposer::class)
        || ! InstalledVersions::isInstalled('laravel/boost')
        || ! InstalledVersions::satisfies(new VersionParser, 'laravel/boost', '>=1.8')) {
        $this->markTestSkipped('Laravel Boost 1.8 or later is not installed.');
    }

    $this->fixture = sys_get_temp_dir().'/api-versioning-boost-'.getmypid();
    $files = new Filesystem;
    $files->deleteDirectory($this->fixture);
    $files->copyDirectory(__DIR__.'/../../resources/boost', $this->fixture.'/vendor/'.BOOST_PACKAGE.'/resources/boost');
    $files->ensureDirectoryExists($this->fixture.'/app');
    $files->put($this->fixture.'/composer.json', (string) json_encode(['require' => [BOOST_PACKAGE => '*']]));
    $files->put($this->fixture.'/composer.lock', (string) json_encode(['packages' => [['name' => BOOST_PACKAGE, 'version' => '1.0.0']], 'packages-dev' => []]));
    $this->app->setBasePath($this->fixture);
});

afterEach(function () {
    if (isset($this->fixture)) {
        (new Filesystem)->deleteDirectory($this->fixture);
    }
});

test('boost discovers the guideline of the selected package', function () {
    $config = new GuidelineConfig;
    $config->aiGuidelines = [BOOST_PACKAGE];

    $guidelines = $this->app->make(GuidelineComposer::class)->config($config)->guidelines();
    $keys = $guidelines->keys()->filter(fn (string $key): bool => str_starts_with($key, BOOST_PACKAGE));

    expect($keys)->not->toBeEmpty();
    expect($guidelines->get($keys->first())['content'])->toContain('$request->apiVersion()');
});

test('boost 2 discovers the skill of the selected package', function () {
    if (! class_exists(SkillComposer::class)) {
        $this->markTestSkipped('Boost 1 installs guidelines only; the skill needs Boost 2.');
    }

    $config = new GuidelineConfig;
    $config->aiGuidelines = [BOOST_PACKAGE];
    // Resolved from the container: its constructor dependencies differ between
    // Boost 2 releases (a Roster on the lowest, a ProjectManager on later ones).
    $skills = $this->app->make(SkillComposer::class)->config($config)->skills();

    expect($skills->keys()->all())->toContain('api-versioning-development');
    expect($skills->get('api-versioning-development')->package)->toBe(BOOST_PACKAGE);
});
