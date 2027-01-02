# Current product specification
Snapshot 2027-01-02; current competition remains unchanged.

## Current baseline
- Laravel 12, Livewire, Flux, Fortify, Filament, Chart.js, PWA; invitation-created accounts only, public registration stays disabled.
- Open Season Jan 1–Jun 30; Closed Season Jul 1–Dec 31, UTC. Every runner chooses a personal distance target for each half-year. Only runs recorded in the current season contribute to current ranking.
- Completion = recorded kilometres / personal season target × 100, rounded to two decimals, descending. Zero/missing target yields zero; above 100% is permitted. Equal percentages currently occupy sequential positions. Goals are reused across years; changing a goal changes the live percentage. Do not invent past target values or rankings.
- Dated runs measured in kilometres; multiple runs per day allowed. Current own run list/add/edit; past seasons read-only in player UI; admin responsibilities distinct and server-authorized. Historical existing data must be retained. No rule/validation changes without approval.
- Public standings show current aggregate distances, targets, percentage, kilometres remaining and season dates. Personal dashboard includes progress and manual logging, authenticated personal yearly/season summaries, and consistent player colors. About, menu, wordmark, theme, install help refreshed.
- Radar is not the ranking: distinct active dates, total distance/target, average and longest run relative to target, longest streak across active dates at most two days apart, normalized weekly distance/target (mathematically equivalent to completion). Dimensions normalized against group maximum; do not change calculations without decision.

## Approved Sprint 7, not released
- Same responsive navigation for guests and players; one account menu; clear My runs vs Past seasons; unified light/dark controls, settings, forms and buttons. Admin-only CMS remains separate.
- Own current-season runs: clear add/edit, newest-first date or distance ordering, confirmation before own current-season deletion; previous seasons read only.
- Public group-level completed-year/season totals only, minimum two contributing runners. No individual dated activity, route/account data or inferred historical targets/rankings.
- Season progress first; compact expandable player rows, responsive with three or more runners, consistent colors and rankings.
- Signed-in, explicit-start foreground installed-PWA distance-only GPS trial. Start/pause/resume/finish, live km/time/optional pace, review before saving via existing manual form; manual logging fallback. Transient coordinates only, no route storage, migration, automatic score/logging, or reliable screen-locked/background guarantee. Test Android and iPhone installation, permissions, lock/switch gaps and field accuracy. No route map or new services.

## Privacy and future direction
Invited signed-in contenders may see each other's individual current/past dated runs once a separately scoped read-only history feature is released. Guests see aggregate data only. GPS routes are never public; any future signed-in route sharing must be opt-in with explicit retention/removal controls. No current route collection or storage. Maintain modest invited growth, explore simpler invitations and private leagues later, without changing current rules.
Radar redesign, historical goal snapshots, further metrics, native/background GPS and supported tracker imports remain separate proposals.
See [principles](product-principles.md), [dated feedback](ideas.md) and [sprint/backlog snapshot](snapshots/2027-01-02.md).
