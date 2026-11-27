---
version: 1
slug: "resources-js-pages-public-home-vue"
primary_target: "resources/js/Pages/Public/Home.vue"
related_targets: []
---

# Homepage (public `/`)

Scope: the public homepage, `resources/js/Pages/Public/Home.vue`, first surface of the
redesign; the world is carried to other pages afterwards. Mode: Persuade.

Audience and job: a newcomer in Amsterdam, usually on a phone, deciding whether to come.
Action: find the next service and plan the visit (when, where, how to get there).
Belief to earn: God is moving here — carried by real worship photo and video at full scale.
Proof on hand: hero video/image, synced YouTube sermons, events, ministries, Instagram.
Constraints: COP blues binding (tenant colour via brand tokens, never hard-coded); only true
content (no invented stats, quotes, events, service names); every section survives empty data
and the admin section toggles; English now, Dutch later (room for longer words).

Chosen direction: Departures — Dutch public wayfinding (NS/GVB departure boards, ANWB blue
signs). Memorable moment: the live departure board of services beside a sign-scale time.

## Direction contract

THESIS: The church is a destination you can actually reach. The page is a station: a blue
sign that says when, a departure board that says what's next, and worship on the platform
screen. It refuses the category hero (photo + slogan + "Join us" button) and rows of cards.

OWN-WORLD: COP blue sign panels (brand-600, tenant colour) and one near-black #111418
departure board with signal-yellow #ffc917 figures open the page; colour is spent once
(user steer: not too much going on), so every band below is white or pale grey with blue
only on sign tiles and line badges and yellow only on the primary action; the blue sign
returns as the closing band. Overpass (Highway Gothic heritage) throughout, heavy and tight
at sign scale, plain tabular figures on the board. Lettered line badges (A, B, C) index
services; route lines with stop dots. Square-cornered panels, no soft cards, no gradients.

STORY: The visitor sees the next service time first, then the live board of all services,
then the worship itself; they believe the place is alive and easy to reach; they tap "Plan
your visit" and get the route (address, times, first-time contact).

FIRST VIEWPORT: Desktop: under the nav, a two-column band ~60vh: left 7/12 blue sign with
pictogram badges, H1 "Sunday 10:00" at ~7rem (time in yellow) and the welcome line; right
5/12 black board listing lines A/B/C with day, time and live countdown, primary yellow
"Plan your visit" button pinned in the board. Below, the hero video/image full-bleed ~40vh
as the platform screen with the tagline as sign caption. Phone: sign, then board, then screen.

FORM: Departures (wayfinding), candidate 7 of 7 on my resonance list; seed:f5c62e50317fe314.
Signature interaction: board rows tick in once on load, split-flap style, and each row's
status ("in 2 days", "today", "now") updates live; reduced motion shows them still.

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

Unresolved: real worship photography from the church (user has lots; to be supplied);
whether a Blender-made 3D sign element earns a place (optional, later).
