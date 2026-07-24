# Styble AI JSON schemas (v0.1)

Server is source of truth. Clients send `schemaId` references in later phases.

## content.v1

**Request**

```json
{
  "action": "generate | rewrite | shorten | expand | tone",
  "tone": "professional | casual | bold | friendly",
  "prompt": "string ≤ 2000",
  "context": {
    "block": "advanced-text | info-box",
    "fields": ["heading", "subHeading", "title", "description", "cta", "badge"],
    "current": { "heading": "…" }
  },
  "locale": "en"
}
```

**Response** — only requested keys, `wp_kses_post` sanitized. **`generate` requires a non-empty `prompt`**; output must be derived from that prompt (mock + live). Rewrite/shorten/expand/tone may use `context.current` when prompt is empty.

```json
{ "heading": "…", "subHeading": "…" }
```

Maps to Advanced Text: `heading` → **Text** (`advancedTextContent`), `subHeading` → **Subheading** (`subHeadingContent`).

## layout.v1

**Request**

```json
{ "prompt": "string ≤ 2000", "mode": "insert | update" }
```

**Response** (validated / allowlisted):

```json
{
  "layoutId": "l-2-60-40",
  "columns": [
    { "blocks": [ { "type": "advanced-text", "advancedTextContent": "…" } ] }
  ]
}
```

Advanced Text block attrs (Styble Pro): `advancedTextContent` (Text, default tag `textHTMLTag: p`), `subHeading` + `subHeadingContent` + `subHeadingHTMLTag` (default `h4`) + `subHeadingPosition` (default `top`). Legacy layout key `headingContent` is accepted and mapped to `advancedTextContent`. Content AI JSON still uses `heading` → Text and `subHeading` → Subheading.

Layouts are **composed from the user prompt** (not a single hardcoded template):

- **Mock / fallback:** `Layout_Composer` analyzes column count, placement (left/right/top), and Styble block kinds, then builds allowlisted JSON.
- **BYOK:** The model returns the same JSON shape; output is validated. Invalid output falls back to the composer.
- Nested types: `accordion` (`items[{title,content}]`), `advanced-tabs` (`tabLabels` + `panes`), `icon-list` (`items[{listText}]`), `info-box` (`title`, `description`, `cta`).
- Copy is enriched from the topic; style cues attach via `Style_Service`.

`Layout_Service::fixture_for_prompt()` delegates to `Layout_Composer::compose()`.

## style.v1

**Request**

```json
{
  "preset": "default | soft | bold | brand | minimal",
  "prompt": "string ≤ 2000 (optional if preset set)"
}
```

`preset` (Look) applies Global Settings CSS vars to the selected Container. `prompt` can override **background**, **text color**, and **border** (and radius).

**Response** (sanitized / allowlisted):

```json
{
  "target": "section",
  "preset": "soft",
  "blockPatches": { "advancedTextColor": "var(--styble-text-color)" },
  "sectionPatches": {
    "horizontalGap": { "device": { "Desktop": 20 }, "unit": { "Desktop": "px" } },
    "verticalGap": { "device": { "Desktop": 16 }, "unit": { "Desktop": "px" } },
    "sectionBg": { "color": { "style": "bgColor", "solidColor": "var(--styble-light-neutral)" } },
    "sectionBorder": { "style": "solid", "color": "var(--styble-border-color)" },
    "sectionBorderWidth": { "value": { "top": 1, "right": 1, "bottom": 1, "left": 1 }, "unit": "px" },
    "sectionBorderRadius": { "value": { "top": 12, "right": 12, "bottom": 12, "left": 12 }, "unit": "px" },
    "sectionPadding": { "device": { "Desktop": { "top": 28, "right": 32, "bottom": 28, "left": 32 } } }
  },
  "childTextPatches": { "advancedTextColor": "var(--styble-text-color)" },
  "globalPreset": null
}
```

Allowlisted attrs: `advancedTextColor`, `advancedTextBg`, `showBg`, `btnTextColor`, `btnBg`, icon/list/separator colors; Container `sectionBg`, gaps, border, padding. Prompt colors expand to **`blockTypePatches`** for every Styble leaf under the section (Text, Buttons, icons, separator, image caption).

Example prompts: `Light background, primary border, rounded corners` · `No border, white background, dark text` · `Background #F0F4FF, border #4649FF`
## page.v1

**Request**

```json
{
  "template": "landing | about | pricing",
  "prompt": "string ≤ 2000"
}
```

**Response** (validated; max 8 sections):

```json
{
  "title": "Product Landing",
  "template": "landing",
  "sections": [
    {
      "id": "hero",
      "label": "Hero",
      "layout": { "layoutId": "l-2-60-40", "columns": [ /* … */ ] },
      "style": { "sectionPatches": { /* optional */ } }
    }
  ]
}
```

Mock templates: Landing (4), About (4), Pricing (4). Each section `layout` is validated like `layout.v1`.

**Apply modes (editor):**

| Mode | Adapter |
|------|---------|
| Insert full page | `insertPage(page, { placement: 'end' })` |
| Insert checked sections | `insertPageSections(page, ids)` |
| Update selected from outline | `updatePageSection(page, { outlineId, sectionClientId })` |

## Editor adapters (`window.stybleAi`)

| Method | Role |
|--------|------|
| `resolveSelection()` | Nearest `styble/container` + leaf |
| `insertLayout(json)` | Insert Container after selection |
| `updateLayout(json, {confirmed})` | `replaceInnerBlocks` on selected Container |
| `insertPage(page, options)` | Insert all (or filtered) outline sections |
| `insertPageSections(page, ids)` | Insert checked outline cards |
| `updatePageSection(page, options)` | Refresh selected Container from one outline card |
| `applyContent(fields, mode)` | Update Advanced Text / Info Box or insert text |
| `applyStyle(style, options)` | Allowlisted color/gap patches on selection/section |
| `applyGlobalPreset(preset)` | Merge colors into Styble Global Settings |
| `confirmGlobalPreset(name)` | Confirm before site-wide token write |
| `confirmReplaceSection()` | Confirm before destructive update |
| `openPageModal(opts)` / `openLayoutModal(opts)` | Modal hosts |

## REST base

`/wp-json/styble-ai/v1/`

| Method | Path | Cap |
|--------|------|-----|
| GET | `/status` | `edit_posts` |
| GET | `/schema` | `edit_posts` |
| POST | `/content` | `edit_posts` (rate limited) |
| POST | `/layout` | `edit_posts` (rate limited) |
| POST | `/style` | `edit_posts` (rate limited) |
| POST | `/page` | `edit_posts` (rate limited) |
| GET/POST | `/settings` | `manage_options` |
| GET | `/providers` | `edit_posts` |
