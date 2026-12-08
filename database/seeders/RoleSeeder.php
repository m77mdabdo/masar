<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles are bundles of atomic permissions.
 *
 * Code must check permissions, never roles: `$user->can('article.publish')`, not
 * `$user->hasRole('editor')`. Editorial reshapes roles without a deploy, and a
 * role check hard-codes today's org chart into the application.
 */
class RoleSeeder extends Seeder
{
    /** @var array<int, string> */
    private const PERMISSIONS = [
        'article.view',
        'article.create',
        'article.update.own',
        'article.update.any',
        'article.delete',
        'article.transition',
        'article.publish',
        'article.factcheck',
        'article.correct',
        'article.seo',
        'article.translate',
        'article.translation.review',
        'translation.review',
        'navigation.manage',
        'homepage.manage',
        'settings.manage',
        'users.manage',
        'roles.manage',
        'intelligence.configure',
        'intelligence.triage',
        'audit.view',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const ROLES = [
        // super_admin is granted everything explicitly below.
        'super_admin' => [],

        'editor_in_chief' => [
            'article.view', 'article.create', 'article.update.own', 'article.update.any',
            'article.delete', 'article.transition', 'article.publish', 'article.factcheck',
            'article.correct', 'article.seo', 'article.translate', 'article.translation.review', 'translation.review', 'navigation.manage', 'homepage.manage',
            'settings.manage', 'users.manage', 'intelligence.configure',
            'intelligence.triage', 'audit.view',
        ],

        'editor' => [
            'article.view', 'article.create', 'article.update.own', 'article.update.any',
            'article.transition', 'article.publish', 'article.correct', 'article.seo', 'article.translate', 'article.translation.review',
            'homepage.manage', 'intelligence.triage', 'audit.view',
        ],

        'writer' => [
            'article.view', 'article.create', 'article.update.own', 'article.transition', 'article.translate',
        ],

        'researcher' => [
            'article.view', 'article.create', 'article.update.own', 'article.transition',
            'intelligence.triage',
        ],

        'fact_checker' => [
            'article.view', 'article.transition', 'article.factcheck',
        ],

        'seo' => [
            'article.view', 'article.update.any', 'article.transition', 'article.seo',
        ],

        // These three are read-only panel users today. They had `media.manage`,
        // which gated nothing anywhere in the codebase — there is no media
        // library surface for it to gate — so the role editor offered a
        // checkbox that granted no capability. Removed rather than left as a
        // promise; a media library resource is in docs/DEFERRED.md and brings the
        // permission back with something behind it.
        'social' => [
            'article.view',
        ],

        'video' => [
            'article.view',
        ],

        'designer' => [
            'article.view',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLES as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');

            $role->syncPermissions(
                $name === 'super_admin' ? self::PERMISSIONS : $permissions,
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
