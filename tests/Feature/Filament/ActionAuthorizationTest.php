<?php

declare(strict_types=1);

/**
 * Filament actions carry no automatic authorization. The framework says so in
 * its own source: "Actions do not have automatic policy-based authorization.
 * Authorization defaults to null (allowed for all users)."
 *
 * PanelAccessTest proves every resource and page is gated. PolicyReachabilityTest
 * proves every ArticlePolicy method has a caller. Neither looks at actions —
 * header, table, bulk or form — and that gap is how `feature` and `unfeature`
 * shipped with no check at all, letting a writer put their own published story
 * on the front page and in the newsletter with no editor in the loop.
 *
 * So: every action declared in the panel must say, in its own chain, who may
 * use it. `authorize()` and `authorizeIndividualRecords()` are the real answer.
 * `visible()` and `hidden()` are accepted because several actions are gated on
 * a record's state rather than on a permission, and `requiresConfirmation()` is
 * not — a confirmation is a question, not a gate.
 *
 * Deliberate exemptions are listed by name, with the reason. A new action
 * cannot join that list by accident.
 */
it('makes every Filament action say who may use it', function (): void {
    /**
     * name => why this one needs no authorize()/visible()/hidden()
     */
    $exempt = [
        // Navigation, settings and the homepage composer authorize per write
        // verb inside the handler, where the record is known.
        // These three go through TransitionArticleStatus, which authorizes,
        // checks the transition map and runs the publish gate before it writes.
        // The action layer is where the rule lives, not the button.
        'publish' => 'PublishArticle -> TransitionArticleStatus::Gate::authorize',
        'schedule' => 'SchedulePublication -> TransitionArticleStatus::Gate::authorize',
        'archive' => 'TransitionArticleStatus::Gate::authorize',

        // Pages that authorize per write verb inside the handler, where the
        // record is known, and re-run canAccess() on hydrate as well as mount.
        'addItem' => 'NavigationManager: Gate::authorize(create) in the handler',
        'flushCache' => 'cache only; changes no record',
        'addSection' => 'HomepageComposer: page gate is homepage.manage',
        'editSection' => 'HomepageComposer: page gate is homepage.manage',
        'duplicate' => 'HomepageComposer: page gate is homepage.manage',
        'preview' => 'renders the composed page; writes nothing',
        'markResolved' => 'NotFoundLog: page gate is settings.manage',
        'check' => 'SourceResource: resource gate is intelligence.configure',

        // Read-only, or a link.
        'open' => 'opens the source URL in a new tab',
        'notDuplicate' => 'triage; the page gate is intelligence.triage',
        'restore' => 'triage; the page gate is intelligence.triage',
    ];

    $files = [];

    foreach (['Resources', 'Pages', 'Widgets'] as $dir) {
        $base = app_path('Filament/'.$dir);

        if (! is_dir($base)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base));

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }

    expect($files)->not->toBeEmpty('no Filament source found to scan');

    $unauthorized = [];

    foreach ($files as $file) {
        $source = (string) file_get_contents($file);

        // Everything from one `…Action::make('name')` to the next is that
        // action's chain. Matching to the closing `;` instead would miss every
        // action declared inside an array, which is most of them.
        preg_match_all(
            '/\b(?:Bulk)?Action::make\(\s*[\'"]([A-Za-z0-9_]+)[\'"]\s*\)/',
            $source,
            $matches,
            PREG_OFFSET_CAPTURE | PREG_SET_ORDER,
        );

        foreach ($matches as $index => $match) {
            $name = $match[1][0];
            $start = $match[0][1] + strlen($match[0][0]);
            $end = isset($matches[$index + 1])
                ? $matches[$index + 1][0][1]
                : strlen($source);
            $chain = substr($source, $start, $end - $start);

            if (array_key_exists($name, $exempt)) {
                continue;
            }

            $declares = str_contains($chain, '->authorize(')
                || str_contains($chain, '->authorizeIndividualRecords(')
                || str_contains($chain, '->visible(')
                || str_contains($chain, '->hidden(');

            if (! $declares) {
                $unauthorized[] = sprintf('%s: %s', str_replace(base_path().'/', '', $file), $name);
            }
        }
    }

    expect($unauthorized)->toBe([], sprintf(
        "Filament actions with no authorize(), authorizeIndividualRecords(), visible() or hidden():\n  %s\n\n".
        "Filament allows an action it cannot resolve a rule for. Add the check, ".
        "or add the action to the exemption list in this test with the reason.",
        implode("\n  ", $unauthorized),
    ));
});
