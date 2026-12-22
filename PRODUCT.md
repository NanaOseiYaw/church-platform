# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

**Primary: newcomers.** People in and around Amsterdam looking for a church — students,
expats, new arrivals, people curious about faith — who have never been to a service.
They arrive on a phone, often from a search result or a social link, and need to decide
whether to come, and know when, where and what to expect, within a minute.

**Also served:** the existing congregation (sermons, events, announcements, giving,
prayer requests) and the church's staff and volunteers, who run the dashboard
(members, departments, events, attendance, sermons, settings).

## Product Purpose

A church website and management platform. The public site's first job is to turn a
stranger into a first-time visitor; its second is to keep the congregation informed
and connected between Sundays. The dashboard lets a small, mostly volunteer team keep
that site current without a developer.

Success: newcomers find service times, location and a welcome quickly and show up;
members find this week's sermon, events and announcements without asking; admins
update content themselves.

## Positioning

Live today for one assembly — The Church of Pentecost Amsterdam (copamsterdam.nl) —
and built from the start to serve **any church as a product**: multi-tenant, with each
church bringing its own name, logo, colours, imagery and content. Design decisions
must therefore work for COP Amsterdam now while staying brand-neutral at the platform
level (nothing COP-specific hard-coded where a tenant setting belongs).

## Operating Context

- Sermons sync automatically from the church's YouTube channel (livestream titles look
  like "NAME || SUNDAY SERVICE || CHURCH || DATE"; the site shows the name part).
- An Instagram feed fills the gallery automatically once a Meta token is configured.
- Content is entered by non-technical admins through Settings and the dashboard;
  pages must degrade gracefully when a field, image or section is empty.
- Deploys are manual on a single Ubuntu server; see DEPLOYMENT.md.

## Capabilities and Constraints

- Stack in place: Laravel 12, Inertia, Vue 3, TypeScript, Tailwind v4.
- Language: **English now; Dutch versions of key pages are planned.** Copy and layout
  should leave room for Dutch (longer words and labels) and avoid text baked into images.
- Multi-tenant: church-specific facts (name, service times, address, socials, hero
  images, section visibility) come from settings, not code.
- Undecided: when Dutch ships and which pages first; product billing and onboarding
  for other churches.

## Brand Commitments

Decided by the user for the current tenant (COP Amsterdam):

- **Binding:** Church of Pentecost official blues as the brand colours.
- **Open in a redesign** (user, 2026-11-27: "if it can be better, don't mind my other
  choices except the COP blues"): the current Helvetica / Arial stack and the small
  uppercase labels above headings. Both are the incumbent look, not commitments.
- **Elevate, don't replace** (user, 2026-11-29): a new concept was built and rejected
  ("now it just looks like AI generated"; "the yellows are too much"; the Dutch-station
  signage idea did not feel like this church). The direction is to take the existing
  look — dark brand-blue page headers, the hero video, white content — "to an incredible
  level", not to invent another visual world. No yellow accent.
- The denomination's own language is used as-is: "Possessing the Nations", Vision 2028,
  the eleven tenets, core values.

## Evidence on Hand

- Real: the church has **lots of photos and video** of services, people and events
  (user, 2026-11-27) — to be supplied for the redesign; synced YouTube sermons; the church's mission/vision and Vision 2028 copy;
  tenet and core-value artwork in `public/images/tenets` and `public/images/core-values`;
  homepage hero video.
- Pending from the church: Instagram token; ministry card photos; a real address and
  phone in settings; a header photo for the Ministries page.
- **Absent — never fabricate:** testimonials or quotes, attendance or membership
  figures, founding year, leadership bios, event listings. The Youth page shipped with
  invented stats, quotes and events once; they were removed (2026-11-27). Show an
  honest empty state or hide the section until real content exists. Confirmed for
  Youth (user, 2026-12-22; PENSA is left off the site for now): Saturdays 18:00 at Kempering 58, ages 13–30. The
  youth leader's name is not to be published yet. Slogan (from the user):
  "Youth! Arise and shine! Youth! Remember your Creator now! Youth! This is our time!" Scroll fades and hover lifts were removed from the
  public site at the user's request; do not add them back.

## Product Principles

1. **A newcomer's first visit is the goal.** The first thing they should come away
   believing is that God is moving here: alive, Spirit-filled worship and preaching.
   When the time, place and welcome compete
   with anything else for attention, they win.
2. **Only true things.** No invented numbers, people, quotes or events; empty is
   better than fake.
3. **Built for volunteers to keep current.** Every section must survive missing
   content and be editable without code.
4. **Tenant-neutral platform, church-specific surface.** One church's identity lives
   in settings, never in the shared components.
5. **Phone first, language-ready.** Designed for a phone in someone's hand, with room
   for Dutch alongside English.
