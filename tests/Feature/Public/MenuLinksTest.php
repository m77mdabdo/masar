<?php

declare(strict_types=1);

use App\Models\HomepageLayout;
use App\Models\Menu;
use App\Models\MenuItem;
use Database\Seeders\CategorySeeder;
use Database\Seeders\SiteStructureSeeder;

/*
 * The footer's «المنصة» column stores `/ar/about` and its siblings as literal
 * strings rather than route names. Nothing checked them: change a route and
 * the footer points at a 404 with no failure at build, test or request time —
 * and no `route()` grep would ever show those pages as linked.
 *
 * docs/DEFERRED.md named two acceptable fixes: a route-name column on the menu
 * item, or a link checker. This is the checker, and it is the cheaper one
 * because it also covers a URL an editor types into the navigation manager.
 */
beforeEach(function (): void {
    HomepageLayout::factory()->create(['is_active' => true]);
});

it('points every hand-typed menu URL at a page that exists', function (): void {
    $this->seed(CategorySeeder::class);
    $this->seed(SiteStructureSeeder::class);

    $items = MenuItem::query()->whereNotNull('url')->get();

    expect($items)->not->toBeEmpty('no menu item carries a literal URL — has the seeder changed?');

    $broken = [];

    foreach ($items as $item) {
        // Relative only. An external link is somebody else's uptime.
        if (! str_starts_with((string) $item->url, '/')) {
            continue;
        }

        $status = $this->get($item->url)->getStatusCode();

        if ($status === 404) {
            $broken[] = $item->url.' → 404';
        }
    }

    expect($broken)->toBe([], implode('; ', $broken));
});

it('fails when a menu item points at a path no route serves', function (): void {
    // The checker above passes trivially if nothing is ever wrong, so this
    // proves it can fail: the invariant, not the absence of a problem today.
    $menu = Menu::firstOrCreate(['key' => 'footer_company'], ['name' => 'تذييل — المنصة']);

    $item = $menu->items()->create([
        'label' => ['ar' => 'صفحة لا وجود لها', 'en' => 'Nowhere'],
        'url' => '/ar/this-page-does-not-exist',
        'sort_order' => 99,
        'is_active' => true,
        'show_desktop' => true,
        'show_mobile' => true,
    ]);

    expect($this->get((string) $item->url)->getStatusCode())->toBe(404);
});
