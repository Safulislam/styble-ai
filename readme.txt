=== Styble AI ===
Contributors: shapedplugin
Requires at least: 6.6
Requires PHP: 7.4
Requires Plugins: styble-pro
Tested up to: 6.8
Stable tag: 0.2.0
License: GPLv2 or later

AI Copilot for Styble Pro — prompt-first text, sections, styles, and pages.

== Description ==

Styble AI is an optional companion plugin for Styble Pro, inspired by native Gutenberg AI builders like [AI Builder](https://wordpress.org/plugins/ai-builder/):

* One premium Copilot sidebar — everything is driven by your prompt
* Auto intent: Text · Section · Style · Page (or pick manually)
* Insert new or Update the selected Styble Container / block
* Design direction chips (Soft, Bold, Brand, Minimal, SaaS, Editorial)
* REST: `/content`, `/layout`, `/style`, `/page` with allowlists
* Mock mode for local/dev without an API key

== Installation ==

1. Install and activate Styble Pro
2. Upload `styble-ai` to `wp-content/plugins/`
3. Activate Styble AI
4. Open Settings → Styble AI (default mode: Mock)
5. In the block editor, open **Styble AI** from the sidebar

== Changelog ==

= 0.2.0 =
* Prompt-first Copilot UI (premium sidebar): Text / Section / Style / Page from one prompt
* Design direction chips + example prompts; smart Auto intent & Insert/Update
* Content Generate requires prompt and derives copy from it (no generic filler)

= 0.1.0 =
* Phase 0–5 scaffold: settings, mock provider, REST, adapters
* Content / Layout / Style / Page generators with allowlists
* Toolbar + layout/page modals
