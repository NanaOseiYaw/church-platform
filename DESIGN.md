---
name: Church of Pentecost Amsterdam
description: Departures — a church you can actually reach, signed like a Dutch station
colors:
  sign-blue: "#1e5aa8"
  sign-blue-deep: "#184a8c"
  station-night: "#0c2648"
  board-black: "#111418"
  board-rule: "#2a2f38"
  signal-yellow: "#ffc917"
  ground: "#ffffff"
  ground-pale: "#fafafa"
  rule: "#e5e5e5"
  ink: "#171717"
  ink-muted: "#525252"
typography:
  display:
    fontFamily: "Overpass, Helvetica Neue, Arial, sans-serif"
    fontSize: "clamp(3.5rem, 9vw, 7.5rem)"
    fontWeight: 800
    lineHeight: 0.9
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Overpass, Helvetica Neue, Arial, sans-serif"
    fontSize: "3rem"
    fontWeight: 800
    lineHeight: 1
    letterSpacing: "-0.025em"
  title:
    fontFamily: "Overpass, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 800
    lineHeight: 1.15
    letterSpacing: "-0.025em"
  body:
    fontFamily: "Overpass, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 400
    lineHeight: 1.625
  board-figure:
    fontFamily: "Overpass, Helvetica Neue, Arial, sans-serif"
    fontSize: "1.875rem"
    fontWeight: 700
    lineHeight: 1
    fontFeature: "tnum"
  label:
    fontFamily: "Overpass, Helvetica Neue, Arial, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 700
    letterSpacing: "0.18em"
rounded:
  sm: "4px"
  md: "6px"
spacing:
  gutter: "24px"
  band-sm: "80px"
  band: "112px"
components:
  button-primary:
    backgroundColor: "{colors.signal-yellow}"
    textColor: "{colors.board-black}"
    rounded: "{rounded.md}"
    padding: "14px 24px"
  button-secondary:
    backgroundColor: "{colors.ground}"
    textColor: "{colors.sign-blue-deep}"
    rounded: "{rounded.md}"
    padding: "12px 20px"
  line-badge:
    backgroundColor: "{colors.sign-blue}"
    textColor: "{colors.ground}"
    rounded: "{rounded.md}"
    size: "40px"
  sign-tile:
    backgroundColor: "{colors.sign-blue}"
    textColor: "{colors.ground}"
    rounded: "{rounded.md}"
    size: "56px"
  nav:
    backgroundColor: "{colors.station-night}"
    textColor: "{colors.ground}"
    height: "68px"
---

# Design System: Church of Pentecost Amsterdam

## Overview

**Creative North Star: "Departures"**

The site is signed like a Dutch station. A newcomer should know, at a glance and at a
distance, when the next service is and how to get there — the way an NS departure board and
an ANWB blue sign tell a traveller everything in one look. The church's blue is the sign;
a near-black departure board lists every weekly service as a lettered line with a live
status; the worship itself plays on the "platform screen" beneath.

Colour is spent once. The opening band carries all the strong colour on the page (sign
blue, board black, signal yellow); everything below is white and pale grey, with blue
confined to small sign tiles and line badges and yellow confined to the one primary action.
The user asked for exactly this restraint ("not too much going on"). Shapes are square-cornered
panels and hairline rules, never soft cards or decorative gradients.

The system is tenant-ready: sign blue, its deeper tone and the nav colour come from the
church's own primary colour at runtime (`brand-600`, `brand-700`, `brand-900`), so another
church gets the same station in its own colour.

**Key Characteristics:**
- One bold band (sign + board), then calm white and pale-grey bands on one rhythm.
- Lettered line badges (A, B, C) index services everywhere; numbered badges index lists.
- Route lines with stop dots carry sequences such as "Plan your visit".
- Heavy, tight Overpass at sign scale; plain tabular figures for every time.
- Real photography and video carry the warmth; the system never fakes it.

## Colors

A signage palette: one saturated blue, one board black, one signal yellow, then neutrals.

### Primary
- **Sign Blue** (#1e5aa8): sign panels, sign tiles, line badges, the closing band, links.
  Runtime-overridden by the church's primary colour.
- **Sign Blue Deep** (#184a8c): link text and hover states on white.

### Secondary
- **Signal Yellow** (#ffc917): board figures, the big service time on the sign, and the
  primary action. Never body text on white (1.6:1).
- **Board Black** (#111418), with **Board Rule** (#2a2f38) dividers: the departure board only.

### Neutral
- **Station Night** (#0c2648): the navigation strip, over a 4px signal-yellow rule.
- **Ground** (#ffffff) and **Ground Pale** (#fafafa): alternating section bands.
- **Rule** (#e5e5e5): hairlines between bands and list rows.
- **Ink** (#171717) headings and **Ink Muted** (#525252) body text on light grounds.

### Named Rules
**The Spent-Once Rule.** Strong colour appears in the opening band and the closing band only.
Sections between are white or pale grey; blue only on tiles and badges, yellow only on the
primary action.

**The Board Black Rule.** Board black means "departure board". It is not a section background.

## Typography

**Display Font:** Overpass (with Helvetica Neue, Arial)
**Body Font:** Overpass

**Character:** Highway Gothic's descendant — open, plain-zeroed, built to be read at a
distance and at speed. Heavy and tight at sign scale, relaxed for reading.

### Hierarchy
- **Display** (800, clamp(3.5rem, 9vw, 7.5rem), 0.9): the service day and time on the sign.
- **Headline** (800, 3rem, 1): section headings beside their sign tile.
- **Title** (800, 1.5rem, 1.15): list and card titles.
- **Body** (400, 1.125rem, 1.625): running text, max ~65ch.
- **Board figure** (700, 1.875rem, tabular): every time on a board.
- **Label** (700, 0.875rem, 0.18em, uppercase): the board header only ("Next services").

### Named Rules
**The Plain Zero Rule.** Times are read at a glance; the face must have an unslashed zero.
(Atkinson Hyperlegible was tried and dropped: its slashed zero read as "1Ø:ØØ".)

## Layout

Full-width bands on one rhythm: 112px vertical padding on desktop (`py-28`), 80px on phones,
inside a 1280px container with 24–32px gutters. The opening band is a 7/5 split at ≥1024px
(sign left, board right); on phones it stacks sign → board, and the primary action repeats
under the big time so it sits in the first screen. More space above a heading than below it.

## Elevation & Depth

Flat. No shadows on content; depth comes from tone (sign blue against board black, white
against pale grey) and from hairline rules. The only motion is the board's rows flipping
into place once, split-flap style, when the board is on screen at load (520ms, ease-out);
reduced motion and below-the-fold boards show the rows still.

## Shapes

Square-cornered sign geometry: 6px radius on panels, tiles, badges and buttons; 4px on small
thumbnails; full circles only for route stop dots. Lists use 1–2px rules, not boxes.

## Components

### Buttons
- **Shape:** sign plate (6px).
- **Primary:** signal yellow with board-black text, bold, 14px × 24px; lifts 2px on hover.
- **Secondary:** 2px border in sign blue (or white at 30% on blue grounds), bold text.

### Line Badge
Square tile with a letter or number, bold tabular: white on sign blue on light grounds,
white with blue text on sign panels. Indexes services (A, B, C) and lists (1, 2, 3).

### Sign Heading
A 56px sign-blue tile with a white pictogram leading a headline, with an optional
"All events →" link at the far end. Replaces small kicker labels above headings.

### Departure Board
Board black panel: label header, one row per weekly service (badge, day, live status,
yellow time), an honest message when no services are set, and the primary action below.

### Navigation
Station Night strip, 64px tall over a 4px signal-yellow rule, white links.

## Do's and Don'ts

### Do:
- **Do** keep strong colour to the opening and closing bands (The Spent-Once Rule).
- **Do** index services with line badges A, B, C in the order the church lists them.
- **Do** set every time in plain tabular figures, 24-hour (10:00, 19:00).
- **Do** show an honest empty state ("Nothing is on the calendar right now") instead of filler.
- **Do** let real worship photography and video carry the warmth.

### Don't:
- **Don't** use board black or sign blue as the background of middle sections.
- **Don't** put small uppercase kicker labels above headings; use a sign tile.
- **Don't** use gradients, glass or soft shadowed cards as decoration.
- **Don't** hard-code the blue; use the brand tokens so each church's colour applies.
