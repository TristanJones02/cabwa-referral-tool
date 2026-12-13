# CABWA Referral Tool: design system plan

How the tool stays on brand without anyone having to remember the brand. Every
colour, size and movement comes from one token file. Every piece of UI is built
once and reused. If something looks off, it is fixed in one place and the whole
tool follows.

Status: plan, agreed before the build. The design board is the visual reference:
https://claude.ai/artifact/YPDys4aNhcS7DZMKfVsX37

---

## 1. Principles

1. **Tokens, never values.** No hex codes, pixel sizes or font names in
   component CSS. Only `var(--wp--preset--…)` and `var(--wp--custom--…)`.
   A lint rule enforces it.
2. **One component, one home.** Markup, CSS and JS for a component live
   together in one folder. A second copy of any component is a bug.
3. **WordPress-native.** `theme.json` for tokens, `block.json` for blocks, the
   Interactivity API for shared state. No CSS framework, no bundler, no React on
   the front end.
4. **Accessible by default, quiet about it.** WCAG 2.2 AA is built into each
   component, so nobody has to add it later. It shows only when someone needs it:
   focus rings for keyboard users, table views for screen readers.
5. **Calm brand.** Blue does the work, yellow is the accent, navy holds the
   frame. Borders, not shadows. Motion only where it tells you something.

---

## 2. Where things live

```
themes/cabwa/
  theme.json                 all tokens (section 3)
  assets/fonts/              Poppins, Atkinson Hyperlegible (self-hosted)
  assets/css/base.css        reset, type, links, focus, .sr-only
  assets/css/print.css       A4 printout rules
  assets/css/admin.css       wp-admin and login skin, built on the same tokens
  templates/, parts/         layout only, made of our blocks
  patterns/style-guide.php   every component in every state (section 7)

plugins/cabwa-core/
  components/<name>/
    render.php               cabwa_render_<name>( array $args ): string
    style.css                that component's styles, loaded only when used
    view.js                  optional, Interactivity API store or small module
  blocks/<name>/block.json   thin wrappers that call a component's render()
  inc/icons.php              cabwa_icon( 'printer' ) inline SVG set
```

Why components sit in the plugin: they are the app's UI and must survive a theme
change. They read only tokens, so they still pick up the theme's look.

Block styles are registered per block, so WordPress loads a component's CSS only
on pages that use it. The finder page never downloads the analytics CSS.

---

## 3. Tokens (`theme.json`)

WordPress turns these into CSS variables:
`--wp--preset--color--cab-blue`, `--wp--custom--radius--md`, and so on.

### Colour

Named by job, not by look, so a later brand tweak never means renaming.

| Token | Value | Job |
|---|---|---|
| `cab-blue` | #0069a4 | Primary actions, links, focus on light, selected states |
| `cab-blue-deep` | #004c76 | Hover and pressed, text on `tint` |
| `navy` | #0b2a3f | Sidebar, sign-in, printout window header, tooltips |
| `yellow` | #fdda25 | Accent only: printout count, tray button, focus on navy |
| `ink` | #10222f | Body text |
| `muted` | #566676 | Secondary text, hints, labels |
| `bg` | #f7f9fb | Page background |
| `surface` | #ffffff | Panels, rows, cards, inputs |
| `tint` | #e8f1f8 | Selected row, active pill, light emphasis |
| `line` | #dbe3eb | Borders and dividers (decorative only) |
| `control` | #74879a | Checkbox and input borders (3.7:1, passes non-text contrast) |
| `on-navy` | #dce8f1 | Text on navy |
| `on-navy-muted` | #9fb4c5 | Secondary text on navy |
| `ok-fg` / `ok-bg` | #17663a / #e3f4ea | Verified |
| `warn-fg` / `warn-bg` | #7a5200 / #fff2cc | Check before use, internal notes |
| `none-fg` / `none-bg` | #4a5662 / #edf0f3 | Not yet verified |
| `danger` | #b3261e | Errors, invalid code |

Measured contrast (all pass AA): blue on white 5.9:1, muted on white 5.9:1,
yellow on navy 10.8:1, ink on yellow 11.8:1, each status pair 6.1 to 6.6:1.

Colour rules:
- **Yellow is never text or an outline on white** (1.4:1). On light screens it
  appears only as a filled shape with ink text on it.
- **Status always has words or an icon too**, never colour alone.
- **One blue for actions.** If something is clickable and primary, it is
  `cab-blue`. Nothing decorative uses it.
- **Charts use `cab-blue` only** (one series), with `cab-blue-deep` for hover.

### Type

| Token | Value |
|---|---|
| `font-heading` | Poppins 600 |
| `font-body` | Atkinson Hyperlegible 400 and 700 |
| `font-code` | `ui-monospace, "SF Mono", Menlo, monospace` (reference codes only) |

Self-hosted through `theme.json` `fontFace`: no Google Fonts request, faster,
nothing sent to a third party.

| Size token | px | Use |
|---|---|---|
| `xs` | 12 | Table headers, hints, timestamps |
| `sm` | 13 | Secondary lines, badges |
| `base` | 15 | Body, controls |
| `md` | 16 | Row titles, sheet headings |
| `lg` | 18 | Panel headings |
| `xl` | 22 | Page titles |
| `2xl` | 30 | Stat tiles, preview phone number |

Body line height 1.5, headings 1.25. Sentence case everywhere. The only
uppercase is the small list header row.

### Spacing, shape, layers

| Group | Tokens |
|---|---|
| Space (4px base) | `1`=4, `2`=8, `3`=12, `4`=16, `5`=20, `6`=24, `8`=32, `10`=40 |
| Radius | `sm`=7 (checkbox), `md`=9 (inputs, buttons), `lg`=12 (panels), `xl`=16 (cards), `pill`=99 |
| Border | 1px `line` for structure, 1.5px `control` for inputs, 2px for focus |
| Shadow | **none.** Separation comes from borders and background. The only overlay is the dim behind the printout window and the tour. |
| Layers | `sheet`=20, `modal`=40, `tour`=70, `boot`=90 |
| Widths | sidebar 232, preview sheet 460, printout window max 820, record panel 420 |
| Breakpoints | container queries on the app, not the window: 680 and 1100 |

### Focus

One rule in `base.css`, never redefined in a component:
- On light: 2px `cab-blue`, 2px offset.
- Inside `.is-dark` areas (sidebar, sign-in, tour card): 2px `yellow`.
- Only on `:focus-visible`, so mouse users never see it.
- Containers that scroll get 4px inner padding so the ring is never clipped.

### Motion

| Token | Value | Use |
|---|---|---|
| `duration-fast` | 120ms | Colour changes, checkbox tick |
| `duration-base` | 200ms | Sheets, tour ring, note box opening |
| `duration-slow` | 450ms | Content settling after load |
| `ease` | `cubic-bezier(.2,.8,.2,1)` | Everything |

Every animation sits inside `@media (prefers-reduced-motion: no-preference)`.
The four branded moments, and no others:
1. **Sign-in intro:** the yellow ring draws around the logo, once per sign-in,
   never between pages.
2. **Loading rows:** placeholder rows the shape of real results, with a soft
   shimmer.
3. **Spinner:** the CAB circle as an arc, inside buttons while saving.
4. **Added pop:** the printout count pops and a ring ripples out.

### Decoration

The logo's circle is the only decoration: thin rings, 2px, at 40% opacity.
At most two per screen, always on navy or behind content, never over text, and
never on the printout.

---

## 4. Components

Each one is a `cabwa_render_<name>()` function with documented `$args`, one
`style.css`, and states expressed through ARIA or data attributes
(`aria-pressed`, `aria-busy`, `data-state`) rather than extra classes, so the
styling always matches what assistive tech hears.

### Primitives

| Component | Variants and states | Notes |
|---|---|---|
| `button` | primary, secondary, quiet, danger; md, lg; busy | Busy keeps its width and shows the spinner. Verb labels: "Add to printout". |
| `icon-button` | with tooltip | Always has an `aria-label`; the tooltip repeats it. |
| `tooltip` | top, bottom | Shows on hover and keyboard focus. Never holds the only copy of information. |
| `checkbox` | standard, large (row pick) | Real `<input>`, custom box drawn over it. Border uses `control`. |
| `field` | text, email, tel, select, textarea; optional tag, hint, error | Label always visible. Errors linked with `aria-describedby`. |
| `toggle-group` | pills, segmented | `aria-pressed` buttons in a labelled group. |
| `badge` | ok, warn, none | Icon and words. |
| `notice` | saved, error | `role="status"` or `role="alert"`. |
| `spinner` | 18px, 24px | `currentColor`, so it takes the button's colour. |
| `skeleton` | row, card | The same grid as the real component, `aria-busy` on the list. |
| `ref-code` | inline, large | Monospace, grouped CAB-XXX-XXX-NNN, select-all on click. |
| `empty-state` | | One sentence and one action. |
| `icon` | ~20 icons | 24 grid, 2px stroke, `currentColor`, decorative ones `aria-hidden`. |

### Composites

| Component | Built from | Notes |
|---|---|---|
| `app-shell` | sidebar nav, printout tray, user and Tour, skip link | The only place the navy frame is drawn. |
| `service-item` | badge, checkbox, tooltip | **One component, two layouts** (row, card). Ctrl or Cmd-click toggles the printout. |
| `results` | service-item, skeleton, empty-state, toggle-group | Cards fit columns to the space and stay cards when the sheet opens. |
| `need-pills` | toggle-group | Scrolls sideways without clipping focus. |
| `preview-sheet` | button, icon-button, field | Docked third column, steps with Up and Down, P to add. |
| `printout-tray` | button | Drop target, solid navy, opens the printout window. |
| `printout-window` | field, toggle-group, button | Dialog: focus moves in, Tab stays inside, Esc closes and returns focus. |
| `printout-sheet` | ref-code | A4. Shares markup with the print stylesheet, so screen and paper never differ. |
| `referral-form` | field, toggle-group, checkbox, button | Every client field optional; visit mode hides the client block. |
| `visit-timeline` | ref-code, badge | Each visit and between-visit note is stamped with who and when. |
| `code-lookup` | field, notice | Live check-digit feedback announced through `aria-live`. |
| `stat-tile` | | Number, label, one line of context. |
| `bar-chart` | tooltip | Server-rendered SVG plus a "Show as table" view from the same data. |
| `ranked-bars` | badge | Horizontal bars, value as text. |
| `tour` | button | Steps defined as data. Dims everything but the target. |
| `sign-in` | button, field | Email and password, a "Forgot your password?" link, and messages for a wrong password or no access. |

### Shared behaviour

The printout list is used by the rows, the sheet, the tray, the printout window
and the printout page. It lives in **one Interactivity API store** (`cabwa/printout`),
so every part updates together and none of them keeps its own copy. The server
renders the first state, so the page is correct before any JavaScript runs.

---

## 5. Code standards

**CSS**
- One file per component. Class prefix `cab-`, then component and element:
  `cab-item`, `cab-item__title`. Modifiers only for layout variants
  (`cab-item--card`). State lives in attributes.
- Only tokens for colour, font, size, space, radius and motion. Stylelint's
  `declaration-strict-value` fails the build on a raw hex or pixel font size.
- No IDs for styling, no `!important`, nesting at most two levels, logical
  properties (`margin-inline`) so layout never fights text direction.

**PHP**
- `cabwa_render_*` functions take an args array with defaults and return a
  string. Escape at output (`esc_html`, `esc_attr`, `esc_url`), never earlier.
- Blocks, templates and admin screens call the same render functions. Markup is
  never copied into a template.
- WordPress coding standards through PHPCS.

**JavaScript**
- Vanilla modules loaded as `viewScriptModule`, no build step.
- Hooks are `data-wp-*` (Interactivity API) or `data-cab-*` attributes, never
  styling classes, so restyling can't break behaviour.
- Things work before JavaScript where they can. The pick checkbox is a real form
  control, and the printout page renders on the server.

**Copy**
- Australian English, sentence case, plain words a Year 7 reader follows.
- Buttons say what happens: "Save referral and print", not "Submit".
- Dates DD/MM/YY in AWST. Phone numbers as the service writes them
  (13 11 14, 1800 007 007).
- No em dashes, no arrows made of characters, no emojis, no exclamation marks.
- Optional fields say "Optional". Required fields say nothing.

**Printout**
- A4, black on white, 12pt body at minimum, 15pt with Large print.
- Nothing relies on colour. The reference code is in monospace and boxed.
- No navigation, sidebar or decoration prints.

---

## 6. wp-admin and sign-in

The admin uses WordPress's own screens and components. We only change:
- a custom admin colour scheme generated from the same `theme.json` tokens;
- the branded sign-in page (the `sign-in` component);
- a trimmed menu and the fields-only edit screens.

We do not restyle core admin forms. That is where admin themes break on updates.
The one exception is wp-login.php (forgotten password, new password, administrator
sign-in): CSS and a few wording filters give it the same split layout as the
workspace sign-in, but WordPress still draws the forms and runs them.

---

## 7. Keeping it that way

- **Style guide page.** A staff-only page renders every component in every
  state: default, hover, focus, selected, busy, empty, error, dark area, print.
  It is the reference for anyone changing the UI.
- **Visual check after updates.** Playwright screenshots the style guide and the
  main screens on staging after each WordPress update and flags any difference.
- **Accessibility check.** axe runs on the same pages in CI. A new violation
  fails the build.
- **Lints.** Stylelint (tokens only) and PHPCS on every commit.
- **Adding a component.** Check this list first. If it is new: a folder under
  `components/`, a render function, a style guide entry, a test. If it is close
  to an existing one, add a variant instead.
- **Changing the brand.** Edit `theme.json`. Nothing else should need touching.
  If something does, that is a token that was missed.

---

## 8. Decisions

- **03/12/26: Interactivity API for shared state.** The printout list, visit
  mode and sheet state live in Interactivity API stores (`cabwa/printout`,
  `cabwa/finder`), not a custom module. It is core, renders on the server first
  and needs no build step.

## 9. Open questions

1. Style guide visible to all staff, or administrators only.
2. Whether CABWA wants staff to sign in with their work Microsoft accounts later (the sign-in component uses WordPress accounts today).
