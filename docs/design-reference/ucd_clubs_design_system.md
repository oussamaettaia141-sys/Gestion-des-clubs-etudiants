---
name: "UCD Clubs — Design System"
description: "Design system for the Université Chouaib Doukkali (UCD) student clubs management platform, balancing deep academic navy, crisp light surfaces, and vibrant indigo-violet actions."
---

## Overview

**UCD Clubs** is the unified student club, event, and membership management platform for Université Chouaib Doukkali (AEI Admin, Club Accounts, Student Space, and Public Portal). The visual identity is **modern, institutional, and approachable**: a deep midnight-navy anchor (`#211F38`) for persistent navigation and split-screen brand panels, paired with luminous white and cool-slate surfaces (`#FCF8FF` / `#FFFFFF`), vibrant indigo-violet (`#3525CD` / `#4F46E5`) for primary actions, and a sharp chartreuse-lime (`#C5D82D`) highlight reserved exclusively for dark-panel eyebrows and badges.

## Colors

The palette derives from the ENSAJ / UCD community visual reference: deep navy authority for structural chrome, high-clarity white cards for data-dense tables and forms, and semantic status tokens for the four required workflow states (*En attente*, *Accepté*, *Refusé*, *Rejeté*).

- **Primary (`#3525CD` / `#4F46E5`):** Interactive buttons, active sidebar items, links, and focus rings.
- **Brand Navy (`#211F38`):** Persistent left sidebar, split-screen hero panels, and dark brand surfaces.
- **Brand Lime (`#C5D82D`):** Eyebrow labels and subtle highlights on dark navy surfaces only (never on light backgrounds).
- **Status Tokens:** Semantic colors for *Accepté* (`success`), *En attente* (`warning`), and *Refusé / Rejeté* (`error` / `danger`), always paired with a text label and icon.

```yaml
colors:
  brand-navy: "#211F38"
  brand-navy-hover: "#302D47"
  on-brand-navy: "#FFFFFF"
  on-brand-navy-muted: "#C7C3E4"
  brand-lime: "#C5D82D"
  success: "#15803D"
  on-success: "#FFFFFF"
  success-container: "#DCFCE7"
  on-success-container: "#14532D"
  warning: "#B45309"
  on-warning: "#FFFFFF"
  warning-container: "#FEF3C7"
  on-warning-container: "#78350F"
  rejected: "#474650"
  on-rejected: "#FFFFFF"
  rejected-container: "#EAE6F4"
  on-rejected-container: "#302F39"
  light:
    primary: "#3525CD"
    on-primary: "#FFFFFF"
    primary-container: "#4F46E5"
    on-primary-container: "#DAD7FF"
    secondary: "#5E5B78"
    on-secondary: "#FFFFFF"
    secondary-container: "#E1DCFE"
    on-secondary-container: "#625F7C"
    tertiary: "#454D00"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#5C6600"
    on-tertiary-container: "#D3E73C"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#F8F7FC"
    on-background: "#1B1B24"
    surface: "#FCF8FF"
    surface-dim: "#DCD8E5"
    surface-bright: "#FCF8FF"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F5F2FF"
    surface-container: "#F0ECF9"
    surface-container-high: "#EAE6F4"
    surface-container-highest: "#E4E1EE"
    on-surface: "#1B1B24"
    surface-variant: "#E3E0F4"
    on-surface-variant: "#464555"
    outline: "#777587"
    outline-variant: "#C7C4D8"
    inverse-surface: "#302F39"
    inverse-on-surface: "#F3EFFC"
    inverse-primary: "#C3C0FF"
  dark:
    primary: "#C3C0FF"
    on-primary: "#1D00A5"
    primary-container: "#4F46E5"
    on-primary-container: "#DAD7FF"
    secondary: "#C7C3E4"
    on-secondary: "#302D47"
    secondary-container: "#494661"
    on-secondary-container: "#B9B5D5"
    tertiary: "#BED125"
    on-tertiary: "#2E3400"
    tertiary-container: "#5C6600"
    on-tertiary-container: "#D3E73C"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#13121B"
    on-background: "#E4E1EE"
    surface: "#13121B"
    surface-dim: "#13121B"
    surface-bright: "#393842"
    surface-container-lowest: "#0E0D16"
    surface-container-low: "#1B1B24"
    surface-container: "#1F1F28"
    surface-container-high: "#2A2933"
    surface-container-highest: "#35343E"
    on-surface: "#E4E1EE"
    surface-variant: "#464555"
    on-surface-variant: "#C7C4D8"
    outline: "#918FA1"
    outline-variant: "#464555"
    inverse-surface: "#E4E1EE"
    inverse-on-surface: "#302F39"
    inverse-primary: "#4D44E3"
```

## Typography

**Alata** brings geometric authority to headings and hero statements, **Instrument Sans** delivers crisp legibility across French UI labels, tables, and forms, and **Spline Sans Mono** handles student IDs, OTP inputs, and tabular metrics.

```yaml
typography:
  display-lg:
    fontFamily: "Alata"
    fontSize: 44px
    fontWeight: 400
    lineHeight: 50px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Alata"
    fontSize: 32px
    fontWeight: 400
    lineHeight: 38px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Alata"
    fontSize: 30px
    fontWeight: 400
    lineHeight: 36px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Alata"
    fontSize: 24px
    fontWeight: 400
    lineHeight: 30px
    letterSpacing: 0px
  title-lg:
    fontFamily: "Instrument Sans"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: 0px
  title-md:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  body-lg:
    fontFamily: "Instrument Sans"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Instrument Sans"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
    letterSpacing: 0.1px
  label-md:
    fontFamily: "Instrument Sans"
    fontSize: 12px
    fontWeight: 600
    lineHeight: 16px
    letterSpacing: 0.25px
  label-sm:
    fontFamily: "Instrument Sans"
    fontSize: 11px
    fontWeight: 600
    lineHeight: 14px
    letterSpacing: 0.5px
  mono-md:
    fontFamily: "Spline Sans Mono"
    fontSize: 14px
    fontWeight: 500
    lineHeight: 20px
    letterSpacing: 0.25px
```

## Layout & Spacing

Authenticated workspaces (Admin AEI, Compte Club, Étudiant) use a **260px fixed dark navy sidebar** (`brand-navy`) on desktop (`lg:` and up), collapsing behind a drawer toggle on tablet and mobile, paired with a **64px top navbar** and a fluid main canvas bounded at `1440px` max width. Public authentication pages use a **50/50 split-screen grid** on desktop collapsing to a centered card on mobile. Spacing follows a strict **4px/8px grid**.

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

Hierarchy relies on **tonal surface contrast and crisp hairline borders** (`outline-variant`) rather than heavy drop shadows. Cards sit on `surface-container-lowest` (`#FFFFFF`) over a `background` (`#F8F7FC`) canvas, with subtle ambient elevation reserved for primary CTA buttons and dropdowns.

## Shapes

Friendly, modern institutional geometry: **12px** (`md`) for inputs, buttons, and sidebar nav items; **16px** (`lg`) for stat cards, tables, and form containers; **9999px** (`full`) for status pills and avatars.

```yaml
rounded:
  sm: 6px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Transitions are crisp and purposeful—no decorative loops. Interactive controls respond immediately; drawers and modals decelerate smoothly. Honour `prefers-reduced-motion`.

```yaml
motion:
  state-change:
    duration: 150ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 240ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 150ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Language & Tone:** French institutional yet warm and clear (*"Accède à ton espace personnel"*, *"Valider l'inscription"*). Avoid robotic jargon.
- **Capitalisation:** Sentence case for headings, buttons, and table headers; uppercase with tracking (`label-sm`) only for compact eyebrows like `ESPACE MEMBRE` or `LA COMMUNAUTÉ UCD`.
- **Action Labels:** Verb-first phrases (*"Se connecter"*, *"Valider"*, *"Refuser"*, *"Créer un événement"*).
- **Status Terminology:** Consistently use the four exact states: **En attente**, **Accepté**, **Refusé**, **Rejeté**.
- **Numbers & Dates:** French formatting (`1 240`, `24 nov. 2026`, `14:30`) with `tabular-nums`.

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Input Field** → `@components/input-field.html` — `input-field-text`, `input-field-icon`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
