<?php

declare(strict_types=1);

use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;

/*
 * The orphan sweep, as an invariant instead of a memory.
 *
 * `tasks/ORPHAN-SWEEP.md` found four real orphans across eleven categories, by
 * greps run by hand — among them three ArticlePolicy methods that were
 * written, documented and never called, so a writer could fact-check their own
 * article while the page said they could not. Exactly one category had a test
 * behind it (PanelAccessTest). These are the other four.
 *
 * Each one carries an allow-list, and an entry on it needs a reason. That is
 * the difference between a test that holds a rule and a list of filenames that
 * quietly grows: an exemption is a decision somebody wrote down.
 *
 * What counts as a call site is deliberately generous. A false positive here
 * fails the build for everyone, so each check looks for the symbol anywhere
 * outside its own definition and its own test, and a dynamic call through a
 * variable is not something a grep can see.
 */

/** Every PHP and Blade file that could reference something. */
function sweepHaystack(): array
{
    static $files = null;

    if ($files !== null) {
        return $files;
    }

    $files = [];

    foreach (['app', 'config', 'database', 'resources/views', 'routes'] as $dir) {
        foreach (File::allFiles(base_path($dir)) as $file) {
            if (in_array($file->getExtension(), ['php', 'json'], true)) {
                $files[str_replace(base_path().'/', '', $file->getPathname())] = (string) $file->getContents();
            }
        }
    }

    return $files;
}

/** Does `$needle` appear anywhere except the files whose paths contain `$exclude`? */
function usedOutside(string $needle, array $exclude): bool
{
    foreach (sweepHaystack() as $path => $contents) {
        foreach ($exclude as $skip) {
            if (str_contains($path, $skip)) {
                continue 2;
            }
        }

        if (str_contains($contents, $needle)) {
            return true;
        }
    }

    return false;
}

it('has a caller for every custom policy method', function (): void {
    // Filament's standard CRUD verbs are called by the framework, not by us.
    $framework = ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny', 'replicate', 'reorder'];

    /** @var array<string, string> method => why it has no call site */
    $exempt = [];

    $orphans = [];

    foreach (File::allFiles(app_path('Policies')) as $file) {
        $class = 'App\\Policies\\'.$file->getFilenameWithoutExtension();

        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $name = $method->getName();

            if ($method->getDeclaringClass()->getName() !== $class || in_array($name, $framework, true)) {
                continue;
            }

            if (array_key_exists($name, $exempt)) {
                continue;
            }

            // `can('correct', $article)`, `authorize('correct')`, `cannot('correct'`.
            $called = usedOutside("'{$name}'", ['app/Policies/', 'tests/'])
                || usedOutside("\"{$name}\"", ['app/Policies/', 'tests/']);

            if (! $called) {
                $orphans[] = $file->getFilename().'::'.$name.'()';
            }
        }
    }

    expect($orphans)->toBe([], sprintf(
        "Policy methods with no caller outside their own class and tests:\n  %s\n\n".
        'A policy method nothing invokes is dead code that reads as protection. '.
        'Call it, delete it, or add it to this test with the reason.',
        implode("\n  ", $orphans),
    ));
});

it('has a caller for every Action', function (): void {
    /** @var array<string, string> class => why it has no call site */
    $exempt = [
        // Called by the framework through the console kernel's schedule, by
        // name rather than by class reference.
        'PurgeExpiredTokens' => 'scheduled by name',
    ];

    $orphans = [];

    foreach (File::allFiles(app_path('Actions')) as $file) {
        $name = $file->getFilenameWithoutExtension();

        if (array_key_exists($name, $exempt)) {
            continue;
        }

        // The class name anywhere else: `app(X::class)`, `new X`, a constructor
        // type-hint, a `use` import.
        if (! usedOutside($name, ['app/Actions/'.$file->getRelativePathname(), 'tests/'])) {
            $orphans[] = 'Actions/'.$file->getRelativePathname();
        }
    }

    expect($orphans)->toBe([], sprintf(
        "Actions nothing calls:\n  %s\n\nAn Action with no caller is a rule nothing enforces.",
        implode("\n  ", $orphans),
    ));
});

it('has a caller for every Blade component', function (): void {
    /** @var array<string, string> tag or top-level folder => why nothing renders it */
    $exempt = [
        // Rendered by Filament, by view name rather than as a component.
        'filament' => 'the panel renders these by view name',

        // Advertising is out of launch scope by the owner's ruling of
        // 2026-10-27, and this slot is kept deliberately with the schema and
        // AdServer: the serving rules are the expensive part to re-derive and
        // cost nothing at rest. docs/DEFERRED.md lists the four things that
        // must exist before it is called from a template.
        'ads' => 'ads are out of scope; the slot is kept with the schema (DEFERRED)',
    ];

    $orphans = [];

    foreach (File::allFiles(resource_path('views/components')) as $file) {
        $relative = str_replace('.blade.php', '', $file->getRelativePathname());
        $tag = 'x-'.str_replace('/', '.', $relative);

        if (array_key_exists(explode('/', $relative)[0], $exempt)) {
            continue;
        }

        // `<x-ui.container>` and `<x-ui.container />`, and the self-closing
        // form a parent uses: any occurrence of the tag name is enough.
        if (! usedOutside($tag, ['views/components/'.$file->getRelativePathname()])) {
            $orphans[] = $tag;
        }
    }

    expect($orphans)->toBe([], sprintf(
        "Blade components nothing renders:\n  %s\n\n".
        'A component no template uses is markup that cannot be wrong, so nobody notices when it is.',
        implode("\n  ", $orphans),
    ));
});

it('has a check for every permission the seeder grants', function (): void {
    // RoleSeeder is the source of truth for what a role may hold, and a
    // permission nothing checks is a checkbox that grants no capability —
    // `media.manage` was held by four roles and gated nothing anywhere,
    // because there is no media library for it to gate.
    /** @var array<string, string> permission => why nothing checks it */
    $exempt = [];

    $this->seed(RoleSeeder::class);

    $orphans = [];

    foreach (Permission::query()->pluck('name') as $permission) {
        if (array_key_exists($permission, $exempt)) {
            continue;
        }

        // `can('article.publish')`, `->permission_to`, a policy, a Filament
        // gate, a middleware string. The seeder itself does not count.
        if (! usedOutside("'{$permission}'", ['database/seeders/RoleSeeder.php', 'tests/'])) {
            $orphans[] = $permission;
        }
    }

    expect($orphans)->toBe([], sprintf(
        "Permissions nothing checks:\n  %s\n\n".
        'A permission with nothing behind it is a promise in a checkbox.',
        implode("\n  ", $orphans),
    ));
});
