/**
 * Styble AI Phase 1 — schema + layout/content adapters (WP globals).
 * Attaches window.stybleAi.
 */
(function (wp, window) {
  "use strict";

  var createBlock = wp.blocks.createBlock;
  var select = wp.data.select;
  var dispatch = wp.data.dispatch;
  var __ = wp.i18n.__;

  var CONTAINER = "styble/container";
  var COLUMN = "styble/column";

  var TYPE_MAP = {
    "advanced-text": "styble/advanced-text",
    "advanced-button": "styble/advanced-button",
    "advanced-buttons": "styble/advanced-buttons",
    button: "styble/advanced-buttons",
    "advanced-image": "styble/advanced-image",
    "info-box": "styble/info-box",
    separator: "styble/separator",
    "icon-list": "styble/icon-list",
    accordion: "styble/accordion",
    "advanced-tabs": "styble/advanced-tabs",
  };

  var LAYOUT_ROWS = {
    "l-1": [[100]],
    "l-2-equal": [[50, 50]],
    "l-2-60-40": [[60, 40]],
    "l-2-40-60": [[40, 60]],
    "l-2-70-30": [[70, 30]],
    "l-2-30-70": [[30, 70]],
    "l-3-equal": [[33.33, 33.33, 33.34]],
    "l-3-50-25-25": [[50, 25, 25]],
    "l-3-25-25-50": [[25, 25, 50]],
    "l-3-25-50-25": [[25, 50, 25]],
    "l-3-60-20-20": [[60, 20, 20]],
    "l-3-20-20-60": [[20, 20, 60]],
    "l-3-20-60-20": [[20, 60, 20]],
    "l-3-40-30-30": [[40, 30, 30]],
    "l-4-equal": [[25, 25, 25, 25]],
    "l-4-40-20-20-20": [[40, 20, 20, 20]],
    "l-4-20-20-20-40": [[20, 20, 20, 40]],
    "l-5-equal": [[20, 20, 20, 20, 20]],
    "l-6-equal": [[16.67, 16.67, 16.66, 16.67, 16.67, 16.66]],
    "l-mr-3x2": [
      [33.33, 33.33, 33.34],
      [33.33, 33.33, 33.34],
    ],
    "l-mr-50-50-100": [[50, 50], [100]],
    "l-mr-50-50x2": [
      [50, 50],
      [50, 50],
    ],
    "l-mr-70-30x2": [
      [70, 30],
      [70, 30],
    ],
  };

  function roundPct(n) {
    var num = Number(n);
    if (!Number.isFinite(num)) {
      return n;
    }
    return Math.round(num * 100) / 100;
  }

  function flattenWidths(rows) {
    return rows.reduce(function (acc, row) {
      return acc.concat(row);
    }, []);
  }

  function responsiveWidth(desktop) {
    var v = roundPct(desktop);
    return {
      device: { Desktop: v, Tablet: v, Mobile: 100 },
      unit: { Desktop: "%", Tablet: "%", Mobile: "%" },
    };
  }

  function emptyResponsiveWidth() {
    return {
      device: { Desktop: "", Tablet: "", Mobile: "" },
      unit: { Desktop: "%", Tablet: "%", Mobile: "%" },
    };
  }

  function layoutColumnWidth(pct, count) {
    return count === 1 ? emptyResponsiveWidth() : responsiveWidth(pct);
  }

  function overrideDesktop(current, desktop) {
    return {
      device: Object.assign({}, (current && current.device) || {}, {
        Desktop: desktop,
      }),
      unit: Object.assign({}, (current && current.unit) || {}, {
        Desktop: (current && current.unit && current.unit.Desktop) || "",
      }),
    };
  }

  function getLayout(id) {
    var rows = LAYOUT_ROWS[id];
    if (!rows) {
      return null;
    }
    return { id: id, rows: rows };
  }

  /**
   * Prefer explicit layoutId; otherwise infer from column count.
   */
  function resolveLayoutId(layout) {
    layout = layout || {};
    if (layout.layoutId && LAYOUT_ROWS[layout.layoutId]) {
      return layout.layoutId;
    }
    var n = Array.isArray(layout.columns) ? layout.columns.length : 0;
    if (n === 1) {
      return "l-1";
    }
    if (n === 2) {
      return "l-2-equal";
    }
    if (n === 3) {
      return "l-3-equal";
    }
    if (n === 4) {
      return "l-4-equal";
    }
    if (n >= 5) {
      return "l-6-equal";
    }
    return "l-2-equal";
  }

  /**
   * Prompt describes multi-column section copy (not a single Text field).
   */
  function looksLikeMultiColumnLayout(prompt) {
    var p = String(prompt || "").toLowerCase();
    return (
      /\b(two|three|four|2|3|4)\b.{0,30}\b(equal\s+)?(feature\s+)?columns?\b/.test(
        p,
      ) ||
      /\bequal\s+feature\s+columns?\b/.test(p) ||
      /\bin every column\b/.test(p) ||
      /\bfeature\s+columns?\b/.test(p) ||
      /\b\d+[-\s]?col/.test(p)
    );
  }

  function isMultiRow(def) {
    return def && def.rows && def.rows.length > 1;
  }

  function isAllowedType(type) {
    return Object.prototype.hasOwnProperty.call(TYPE_MAP, type);
  }

  /**
   * Climb to nearest styble/container; also return leaf selection.
   */
  function resolveSelection() {
    var be = select("core/block-editor");
    var leafId = be.getSelectedBlockClientId();
    if (!leafId) {
      return {
        leafClientId: null,
        sectionClientId: null,
        leafName: null,
        sectionName: null,
        modeSuggestion: "insert",
        hasInnerBlocks: false,
      };
    }
    var leaf = be.getBlock(leafId);
    var leafName = leaf ? leaf.name : null;
    var sectionId = leafId;
    var sectionName = leafName;
    var parents = be.getBlockParents(leafId) || [];
    for (var i = parents.length - 1; i >= 0; i--) {
      var p = be.getBlock(parents[i]);
      if (p && p.name === CONTAINER) {
        sectionId = parents[i];
        sectionName = CONTAINER;
        break;
      }
    }
    if (leafName === CONTAINER) {
      sectionId = leafId;
      sectionName = CONTAINER;
    }
    var section = be.getBlock(sectionId);
    var hasInners = !!(
      section &&
      section.innerBlocks &&
      section.innerBlocks.length
    );
    return {
      leafClientId: leafId,
      sectionClientId: sectionName === CONTAINER ? sectionId : null,
      leafName: leafName,
      sectionName: sectionName,
      modeSuggestion:
        sectionName === CONTAINER ||
        leafName === "styble/advanced-text" ||
        leafName === "styble/info-box"
          ? "update"
          : "insert",
      hasInnerBlocks: hasInners,
    };
  }

  /**
   * Main Text field from layout/API specs (supports legacy headingContent).
   */
  function textContentFromSpec(raw) {
    raw = raw || {};
    return toRichTextValue(
      raw.advancedTextContent || raw.headingContent || raw.heading || "",
    );
  }

  function attrsForBlock(type, raw) {
    raw = raw || {};
    switch (type) {
      case "advanced-text": {
        var hasSub =
          !!raw.subHeading && !!(raw.subHeadingContent || "").toString().trim();
        var attrs = {
          advancedTextContent: textContentFromSpec(raw),
          subHeading: hasSub,
          textHTMLTag: raw.textHTMLTag || "p",
          textAliment: raw.textAliment || "left",
        };
        if (hasSub) {
          attrs.subHeadingContent = toRichTextValue(raw.subHeadingContent);
          attrs.subHeadingPosition =
            raw.subHeadingPosition === "bottom" ? "bottom" : "top";
          attrs.subHeadingHTMLTag = raw.subHeadingHTMLTag || "h4";
          attrs.subHeadingAliment = raw.subHeadingAliment || "left";
        } else {
          attrs.subHeadingContent = "";
          attrs.subHeadingPosition = "top";
        }
        return attrs;
      }
      case "advanced-button":
        return { labelText: raw.labelText || __("Button", "styble-ai") };
      case "advanced-buttons":
        return {
          direction: "row",
          justify: "center",
          buttonAlign: "stretch",
          wrap: "wrap",
        };
      case "advanced-image":
        return { placeholder: raw.placeholder !== false };
      case "separator":
        return {};
      case "info-box":
        return { layoutType: raw.layoutType || "layout1" };
      case "icon-list":
        return { layoutType: raw.layoutType || "style-one" };
      case "accordion":
        return {
          initialDisplay: raw.initialDisplay || "open_first",
          multipleOpen: true,
        };
      case "advanced-tabs":
        return {
          tabStyle: raw.tabStyle || "style-1",
          tabLabels:
            Array.isArray(raw.tabLabels) && raw.tabLabels.length
              ? raw.tabLabels.slice(0, 8)
              : ["Tab 1", "Tab 2", "Tab 3"],
          activeTab: 0,
        };
      default:
        return {};
    }
  }

  /**
   * Section CTAs must be Advanced Buttons (parent) + Advanced Button (child).
   * Lone advanced-button is only valid under advanced-buttons or info-box.
   */
  function createAdvancedButtonsBlock(spec) {
    spec = spec || {};
    var label =
      spec.labelText ||
      (spec.buttons && spec.buttons[0] && spec.buttons[0].labelText) ||
      __("Learn More", "styble-ai");
    var button = createBlock("styble/advanced-button", {
      labelText: label,
    });
    return createBlock(
      "styble/advanced-buttons",
      attrsForBlock("advanced-buttons", spec),
      [button],
    );
  }

  /**
   * Icon List with list items (optional icon-picker children).
   */
  function createIconListBlock(spec) {
    spec = spec || {};
    var items = Array.isArray(spec.items) ? spec.items : [];
    if (!items.length) {
      items = [{ listText: __("List item", "styble-ai") }];
    }
    var parentAttrs = attrsForBlock("icon-list", spec);
    // Styble Pro parent text color (note casing) — syncs into list items via hook.
    if (spec.iconListTextcolor || spec.listTextColor) {
      parentAttrs.iconListTextcolor =
        spec.iconListTextcolor || spec.listTextColor;
      parentAttrs.iconListTextcolorHover =
        spec.iconListTextcolorHover ||
        spec.listTextColorHover ||
        parentAttrs.iconListTextcolor;
    }
    if (spec.iconListIconColor) {
      parentAttrs.iconListIconColor = spec.iconListIconColor;
      parentAttrs.iconListIconColorHover =
        spec.iconListIconColorHover || spec.iconListIconColor;
    }
    var children = items.slice(0, 8).map(function (item) {
      var child = {
        listText:
          (item && (item.listText || item.text)) ||
          __("List item", "styble-ai"),
      };
      if (parentAttrs.iconListTextcolor) {
        child.listTextColor = parentAttrs.iconListTextcolor;
        child.listTextColorHover =
          parentAttrs.iconListTextcolorHover || parentAttrs.iconListTextcolor;
      }
      return createBlock("styble/icon-list-item", child);
    });
    return createBlock("styble/icon-list", parentAttrs, children);
  }

  /**
   * Accordion FAQ — items with Advanced Text answers.
   */
  function createAccordionBlock(spec) {
    spec = spec || {};
    var items = Array.isArray(spec.items) ? spec.items : [];
    if (!items.length) {
      items = [{ title: __("Question", "styble-ai"), content: "" }];
    }
    var children = items.slice(0, 8).map(function (item, index) {
      var title =
        (item && (item.title || item.accordionTitle)) ||
        __("Question", "styble-ai") + " " + (index + 1);
      var content = (item && item.content) || "";
      var answer = createBlock("styble/advanced-text", {
        advancedTextContent: content,
        textHTMLTag: "p",
        subHeading: false,
      });
      return createBlock(
        "styble/accordion-item",
        {
          accordionTitle: title,
          keepOpen: index === 0,
        },
        [answer],
      );
    });
    return createBlock(
      "styble/accordion",
      attrsForBlock("accordion", spec),
      children,
    );
  }

  /**
   * Advanced Tabs — parent tabLabels + pane inners.
   */
  function createAdvancedTabsBlock(spec) {
    spec = spec || {};
    var labels = Array.isArray(spec.tabLabels)
      ? spec.tabLabels.slice(0, 8)
      : [];
    if (!labels.length) {
      labels = ["Tab 1", "Tab 2", "Tab 3"];
    }
    var panes = Array.isArray(spec.panes) ? spec.panes : [];
    var children = labels.map(function (label, index) {
      var pane = panes[index] || { blocks: [] };
      var inners = (pane.blocks || [])
        .map(createLeafBlock)
        .filter(Boolean)
        .slice(0, 8);
      if (!inners.length) {
        inners = [
          createBlock("styble/advanced-text", {
            advancedTextContent: label,
            textHTMLTag: "p",
            subHeading: false,
          }),
        ];
      }
      return createBlock("styble/advanced-tab-pane", {}, inners);
    });
    return createBlock(
      "styble/advanced-tabs",
      attrsForBlock(
        "advanced-tabs",
        Object.assign({}, spec, { tabLabels: labels }),
      ),
      children,
    );
  }

  /**
   * Info Box layout1 tree for feature-card columns.
   */
  function createInfoBoxBlock(spec) {
    spec = spec || {};
    var title = spec.title || spec.heading || __("Feature", "styble-ai");
    var desc = spec.description || spec.subHeading || "";
    var cta = spec.cta || spec.labelText || __("Learn More", "styble-ai");
    var icon = createBlock("styble/icon-picker", {
      featuredIcon: { source: "icon", iconName: "star", image: "" },
    });
    var titleBlock = createBlock("styble/advanced-text", {
      className: "styble-ib-title",
      advancedTextContent: title,
      textHTMLTag: "h3",
      subHeading: false,
    });
    var descBlock = createBlock("styble/advanced-text", {
      className: "styble-ib-description",
      advancedTextContent: desc,
      textHTMLTag: "p",
      subHeading: false,
    });
    var button = createBlock("styble/advanced-button", {
      labelText: cta,
    });
    return createBlock("styble/info-box", attrsForBlock("info-box", spec), [
      icon,
      titleBlock,
      descBlock,
      button,
    ]);
  }

  function createLeafBlock(spec) {
    var type = spec && spec.type;
    // Map legacy "button" / bare advanced-button → Advanced Buttons group.
    if (
      type === "button" ||
      type === "advanced-button" ||
      type === "advanced-buttons"
    ) {
      return createAdvancedButtonsBlock(spec);
    }
    if (type === "icon-list") {
      return createIconListBlock(spec);
    }
    if (type === "accordion") {
      return createAccordionBlock(spec);
    }
    if (type === "advanced-tabs") {
      return createAdvancedTabsBlock(spec);
    }
    if (type === "info-box") {
      return createInfoBoxBlock(spec);
    }
    if (!isAllowedType(type)) {
      return null;
    }
    return createBlock(TYPE_MAP[type], attrsForBlock(type, spec));
  }

  /**
   * Build column blocks from validated layout JSON.
   */
  function buildLayoutBlocks(layout) {
    layout = layout || {};
    var layoutId = resolveLayoutId(layout);
    var def = getLayout(layoutId);
    var widths = flattenWidths(def.rows).map(roundPct);
    var colsSpec = Array.isArray(layout.columns) ? layout.columns : [];
    var count = Math.max(widths.length, colsSpec.length);
    // If JSON has more columns than the layout template, pad equal widths.
    if (colsSpec.length > widths.length) {
      var even = roundPct(100 / colsSpec.length);
      widths = colsSpec.map(function () {
        return even;
      });
      count = widths.length;
    }

    return widths.map(function (pct, i) {
      var spec = colsSpec[i] || { blocks: [] };
      var children = (spec.blocks || [])
        .map(createLeafBlock)
        .filter(Boolean)
        .slice(0, 8);
      return createBlock(
        COLUMN,
        { columnWidth: layoutColumnWidth(pct, count) },
        children,
      );
    });
  }

  function containerAttrsFromLayout(layoutId, existing) {
    existing = existing || {};
    var def = getLayout(layoutId) || getLayout("l-2-equal");
    var widths = flattenWidths(def.rows);
    return {
      layoutSelected: true,
      layout: def.id,
      columns: widths.length,
      direction: overrideDesktop(existing.direction, "row"),
      flexWrap: overrideDesktop(
        existing.flexWrap,
        isMultiRow(def) ? "wrap" : "nowrap",
      ),
    };
  }

  /**
   * Insert a new Container (with columns) at root or after selection.
   */
  function insertLayout(layout, placement) {
    placement = placement || "after-selection";
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var layoutId = resolveLayoutId(layout);
    var columns = buildLayoutBlocks(layout);
    var container = createBlock(
      CONTAINER,
      containerAttrsFromLayout(layoutId, {}),
      columns,
    );

    var selected = be.getSelectedBlockClientId();
    var root = selected ? be.getBlockRootClientId(selected) : "";
    var index = selected
      ? be.getBlockIndex(selected) + 1
      : be.getBlocks().length;

    if (placement === "before-selection" && selected) {
      index = be.getBlockIndex(selected);
    }
    if (placement === "end") {
      root = "";
      index = be.getBlocks().length;
    }

    ed.insertBlocks([container], index, root || undefined, false);
    ed.selectBlock(container.clientId);
    if (layout && layout.style) {
      applyStyle(layout.style, {
        clientId: container.clientId,
        sectionClientId: container.clientId,
      });
    }
    return container.clientId;
  }

  /**
   * Replace inners of selected (or options.sectionClientId) Container.
   */
  function updateLayout(layout, options) {
    options = options || {};
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var sel = resolveSelection();
    var sectionClientId = options.sectionClientId || sel.sectionClientId;

    if (!sectionClientId) {
      return { ok: false, reason: "no-section" };
    }

    var block = be.getBlock(sectionClientId);
    if (!block || block.name !== CONTAINER) {
      return { ok: false, reason: "no-section" };
    }

    var hasInners = !!(block.innerBlocks && block.innerBlocks.length);
    if (hasInners && !options.force && !options.confirmed) {
      return {
        ok: false,
        reason: "needs-confirm",
        selection: { sectionClientId: sectionClientId, hasInnerBlocks: true },
      };
    }

    var layoutId = resolveLayoutId(layout);
    var columns = buildLayoutBlocks(layout);
    ed.replaceInnerBlocks(sectionClientId, columns, false);
    ed.updateBlockAttributes(
      sectionClientId,
      containerAttrsFromLayout(layoutId, block.attributes || {}),
    );
    ed.selectBlock(sectionClientId);
    if (layout && layout.style) {
      applyStyle(layout.style, {
        clientId: sectionClientId,
        sectionClientId: sectionClientId,
      });
    }
    return {
      ok: true,
      clientId: sectionClientId,
      layoutId: layoutId,
      columnCount: columns.length,
    };
  }

  function confirmReplaceSection() {
    return window.confirm(
      __(
        "Replace the content of this section? This cannot be undone except with editor Undo.",
        "styble-ai",
      ),
    );
  }

  function isDynamicContentBound(attributes, fieldKey) {
    var dc = attributes && attributes.dynamicContent;
    if (!dc || typeof dc !== "object") {
      return false;
    }
    var section = dc[fieldKey];
    if (!section) {
      return false;
    }
    // Legacy single binding object.
    if (section.field || section.source || section.enabled || section.enable) {
      return !!(section.field || section.enable || section.enabled);
    }
    // Bindings array / map.
    if (Array.isArray(section)) {
      return section.some(function (b) {
        return b && (b.enable || b.enabled || b.field);
      });
    }
    if (section.bindings && Array.isArray(section.bindings)) {
      return section.bindings.some(function (b) {
        return b && (b.enable || b.enabled || b.field);
      });
    }
    // Object map of bindings.
    var keys = Object.keys(section);
    for (var i = 0; i < keys.length; i++) {
      var b = section[keys[i]];
      if (b && typeof b === "object" && (b.enable || b.enabled || b.field)) {
        return true;
      }
    }
    return false;
  }

  function getInfoBoxSnapshot(clientId) {
    var be = select("core/block-editor");
    var root = be.getBlock(clientId);
    var snap = { title: "", description: "", cta: "", badge: "" };
    if (!root) {
      return snap;
    }
    if (root.attributes && root.attributes.badgeText) {
      snap.badge = root.attributes.badgeText;
    }
    function walk(blocks) {
      (blocks || []).forEach(function (b) {
        if (b.name === "styble/advanced-text") {
          var cn = (b.attributes && b.attributes.className) || "";
          var html = (b.attributes && b.attributes.advancedTextContent) || "";
          if (cn.indexOf("styble-ib-title") !== -1) {
            snap.title = html;
          } else if (cn.indexOf("styble-ib-description") !== -1) {
            snap.description = html;
          }
        }
        if (b.name === "styble/advanced-button" && b.attributes) {
          snap.cta = b.attributes.labelText || snap.cta;
        }
        if (b.innerBlocks && b.innerBlocks.length) {
          walk(b.innerBlocks);
        }
      });
    }
    walk(root.innerBlocks);
    return snap;
  }

  /**
   * Infer target block + fields from the user prompt.
   * Advanced Text: JSON "heading" → Text (advancedTextContent); "subHeading" → Subheading.
   * Plain prompt → Text only (subHeading off).
   * Text + Subheading + CTA → Info Box.
   *
   * @param {string} prompt Prompt.
   * @return {{ target: string, fields: string[], enableSubHeading: boolean }}
   */
  function planFromPrompt(prompt) {
    var p = String(prompt || "").toLowerCase();
    var wantsText = /\b(text|heading|headline|title|h1|h2)\b/.test(p);
    var wantsSub =
      /\b(sub[-\s]?heading|sub[-\s]?head|subtitle|sub[-\s]?title)\b/.test(p);
    var wantsCta =
      /\b(cta|call[-\s]?to[-\s]?action|\bbtn\b)\b/.test(p) ||
      (/\bbuttons?\b/.test(p) && !/\badvanced\s+buttons?\b/.test(p));

    // Explicit Info Box trio.
    if (wantsText && wantsSub && wantsCta) {
      return {
        target: "info-box",
        fields: ["title", "description", "cta"],
        enableSubHeading: false,
      };
    }

    // Advanced Text Text + Subheading when asked.
    if (wantsSub) {
      return {
        target: "advanced-text",
        fields: ["heading", "subHeading"],
        enableSubHeading: true,
      };
    }

    // Default: Advanced Text Text field only (block default: Subheading off).
    return {
      target: "advanced-text",
      fields: ["heading"],
      enableSubHeading: false,
    };
  }

  /**
   * Insert Info Box (layout1 defaults) and fill title / description / CTA.
   */
  function insertInfoBox(fields, placement) {
    placement = placement || "after-selection";
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var title = toRichTextValue(fields.title || fields.heading || "");
    var desc = toRichTextValue(fields.description || fields.subHeading || "");
    var cta = toRichTextValue(fields.cta || __("Learn More", "styble-ai"));

    var icon = createBlock("styble/icon-picker", {
      featuredIcon: { source: "icon", iconName: "star", image: "" },
    });
    var titleBlock = createBlock("styble/advanced-text", {
      className: "styble-ib-title",
      advancedTextContent: title,
      textHTMLTag: "h3",
      subHeading: false,
    });
    var descBlock = createBlock("styble/advanced-text", {
      className: "styble-ib-description",
      advancedTextContent: desc,
      textHTMLTag: "p",
      subHeading: false,
    });
    var button = createBlock("styble/advanced-button", {
      labelText: cta || __("Learn More", "styble-ai"),
    });
    var box = createBlock("styble/info-box", { layoutType: "layout1" }, [
      icon,
      titleBlock,
      descBlock,
      button,
    ]);

    var selected = be.getSelectedBlockClientId();
    var root = selected ? be.getBlockRootClientId(selected) : "";
    var index = selected
      ? be.getBlockIndex(selected) + 1
      : be.getBlocks().length;
    if (placement === "end") {
      root = "";
      index = be.getBlocks().length;
    }
    ed.insertBlocks([box], index, root || undefined, false);
    ed.selectBlock(box.clientId);
    return {
      ok: true,
      mode: "insert",
      clientId: box.clientId,
      blockName: "styble/info-box",
      applied: { title: title, description: desc, cta: cta },
    };
  }

  /**
   * Apply content fields to Advanced Text / Info Box, or insert new block.
   * Advanced Text: heading → Text (advancedTextContent); subHeading → Subheading.
   * Don't enable Subheading unless requested; use Info Box for Text+Subheading+CTA.
   *
   * @param {Object} fields Response fields.
   * @param {string} mode   auto|update|insert
   * @param {Object} options { clientId, blockName, plan, prompt }
   */
  function applyContent(fields, mode, options) {
    fields = Object.assign({}, fields || {});
    // Alias: "text" → Advanced Text Text field (advancedTextContent).
    if (
      fields.text != null &&
      (fields.heading == null || fields.heading === "")
    ) {
      fields.heading = fields.text;
    }
    mode = mode || "auto";
    options = options || {};
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var sel = resolveSelection();
    var clientId = options.clientId || sel.leafClientId;
    var blockName = options.blockName || sel.leafName;
    var skipped = [];
    var plan = options.plan || planFromPrompt(options.prompt || "");

    if (clientId && !blockName) {
      var b0 = be.getBlock(clientId);
      blockName = b0 ? b0.name : null;
    }

    // Prefer Info Box insert when the plan says so (and not already updating an Info Box).
    var wantInfoBox =
      plan.target === "info-box" ||
      (fields.title && fields.description && fields.cta) ||
      (fields.heading && fields.subHeading && fields.cta);

    if (clientId && (blockName === CONTAINER || blockName === COLUMN)) {
      if (wantInfoBox && mode !== "update") {
        // Fall through to insert info-box.
      } else {
        var nested = findFirstTextClientId(clientId);
        if (nested) {
          clientId = nested;
          blockName = "styble/advanced-text";
        }
      }
    }

    var useUpdate =
      mode === "update" ||
      (mode === "auto" &&
        (blockName === "styble/advanced-text" ||
          blockName === "styble/info-box"));

    if (useUpdate && blockName === "styble/info-box" && clientId) {
      var ibFields = Object.assign({}, fields);
      if (ibFields.description == null && ibFields.subHeading != null) {
        ibFields.description = ibFields.subHeading;
      }
      if (ibFields.title == null && ibFields.heading != null) {
        ibFields.title = ibFields.heading;
      }
      var ib = applyInfoBoxContent(clientId, ibFields);
      ib.skipped = ib.skipped || [];
      return ib;
    }

    if (useUpdate && blockName === "styble/advanced-text" && clientId) {
      var attrs = {};
      var leaf = be.getBlock(clientId);
      var current = (leaf && leaf.attributes) || {};
      var alreadyHasSub = !!current.subHeading;
      var allowSub =
        plan.enableSubHeading ||
        (alreadyHasSub &&
          fields.subHeading != null &&
          String(fields.subHeading) !== "");

      if (fields.heading != null && String(fields.heading) !== "") {
        if (isDynamicContentBound(current, "advancedTextContent")) {
          skipped.push("heading");
        } else {
          // Advanced Text UI label: "Text" → advancedTextContent.
          attrs.advancedTextContent = toRichTextValue(fields.heading);
        }
      }
      // Never turn on Subheading unless the prompt asked (or it was already on).
      if (
        allowSub &&
        fields.subHeading != null &&
        String(fields.subHeading) !== ""
      ) {
        if (isDynamicContentBound(current, "subHeadingContent")) {
          skipped.push("subHeading");
        } else {
          // Advanced Text UI label: "Subheading" → subHeadingContent.
          attrs.subHeadingContent = toRichTextValue(fields.subHeading);
          attrs.subHeading = true;
          attrs.subHeadingPosition = "top";
          attrs.subHeadingHTMLTag = current.subHeadingHTMLTag || "h4";
        }
      }
      if (Object.keys(attrs).length) {
        ed.updateBlockAttributes(clientId, attrs);
        ed.selectBlock(clientId);
      }
      return {
        ok: Object.keys(attrs).length > 0 || skipped.length > 0,
        mode: "update",
        clientId: clientId,
        blockName: "styble/advanced-text",
        skipped: skipped,
        applied: attrs,
      };
    }

    if (mode === "update") {
      return { ok: false, reason: "no-target", skipped: skipped };
    }

    // Insert: Info Box when prompt defines heading + subHeading + CTA.
    if (wantInfoBox) {
      return insertInfoBox(fields, options.placement || "after-selection");
    }

    // Insert Advanced Text — Text filled; Subheading only when prompt asked.
    var textAttrs = {
      advancedTextContent: toRichTextValue(
        fields.heading || fields.title || "",
      ),
      subHeading: false,
      textHTMLTag: "p",
    };
    if (
      plan.enableSubHeading &&
      fields.subHeading != null &&
      String(fields.subHeading) !== ""
    ) {
      textAttrs.subHeading = true;
      textAttrs.subHeadingContent = toRichTextValue(fields.subHeading);
      textAttrs.subHeadingPosition = "top";
      textAttrs.subHeadingHTMLTag = "h4";
    } else {
      textAttrs.subHeadingContent = "";
    }
    var block = createBlock("styble/advanced-text", textAttrs);
    var selected = be.getSelectedBlockClientId();
    var root = selected ? be.getBlockRootClientId(selected) : "";
    var index = selected
      ? be.getBlockIndex(selected) + 1
      : be.getBlocks().length;
    ed.insertBlocks([block], index, root || undefined, false);
    ed.selectBlock(block.clientId);
    return {
      ok: true,
      mode: "insert",
      clientId: block.clientId,
      blockName: "styble/advanced-text",
      skipped: skipped,
      applied: textAttrs,
    };
  }

  /**
   * Plain AI strings → RichText-friendly value (no empty HTML wrappers).
   */
  function toRichTextValue(text) {
    text = String(text == null ? "" : text);
    text = text.replace(/<[^>]+>/g, "").trim();
    return text;
  }

  /**
   * First styble/advanced-text under a root client id.
   */
  function findFirstTextClientId(rootClientId) {
    var be = select("core/block-editor");
    var root = be.getBlock(rootClientId);
    if (!root) {
      return null;
    }
    var found = null;
    function walk(blocks) {
      (blocks || []).some(function (b) {
        if (found) {
          return true;
        }
        if (b.name === "styble/advanced-text") {
          found = b.clientId;
          return true;
        }
        if (b.innerBlocks && b.innerBlocks.length) {
          walk(b.innerBlocks);
        }
        return false;
      });
    }
    walk(root.innerBlocks);
    return found;
  }

  function applyInfoBoxContent(clientId, fields) {
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var root = be.getBlock(clientId);
    var skipped = [];
    var applied = 0;
    if (!root) {
      return { ok: false, reason: "missing", skipped: skipped };
    }

    function walk(blocks) {
      (blocks || []).forEach(function (b) {
        if (b.name === "styble/advanced-text") {
          var cn = (b.attributes && b.attributes.className) || "";
          var cur = b.attributes || {};
          if (cn.indexOf("styble-ib-title") !== -1) {
            var titleVal = fields.title != null ? fields.title : fields.heading;
            if (titleVal != null) {
              if (isDynamicContentBound(cur, "advancedTextContent")) {
                skipped.push("title");
              } else {
                ed.updateBlockAttributes(b.clientId, {
                  advancedTextContent: titleVal,
                });
                applied++;
              }
            }
          } else if (
            cn.indexOf("styble-ib-description") !== -1 &&
            fields.description != null
          ) {
            if (isDynamicContentBound(cur, "advancedTextContent")) {
              skipped.push("description");
            } else {
              ed.updateBlockAttributes(b.clientId, {
                advancedTextContent: fields.description,
              });
              applied++;
            }
          }
        }
        if (b.name === "styble/advanced-button" && fields.cta != null) {
          ed.updateBlockAttributes(b.clientId, { labelText: fields.cta });
          applied++;
        }
        if (b.innerBlocks && b.innerBlocks.length) {
          walk(b.innerBlocks);
        }
      });
    }
    walk(root.innerBlocks);
    // Only touch badge when the prompt/plan explicitly returned it.
    if (fields.badge != null && String(fields.badge) !== "") {
      ed.updateBlockAttributes(clientId, { badgeText: fields.badge });
      applied++;
    }
    return {
      ok: applied > 0 || skipped.length > 0,
      mode: "update",
      clientId: clientId,
      skipped: skipped,
    };
  }

  /**
   * Apply already-enriched layout copy onto each column's Advanced Text
   * (updates all columns — not only the first).
   */
  function applyLayoutTextsToSection(sectionClientId, layout) {
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var root = be.getBlock(sectionClientId);
    if (!root || root.name !== CONTAINER) {
      return { ok: false, reason: "no-section" };
    }
    var colsSpec = Array.isArray(layout && layout.columns)
      ? layout.columns
      : [];
    var colBlocks = root.innerBlocks || [];
    var applied = 0;

    colBlocks.forEach(function (col, i) {
      var spec = colsSpec[i] || { blocks: [] };
      var textSpecs = (spec.blocks || []).filter(function (b) {
        return b && b.type === "advanced-text";
      });
      var textIdx = 0;
      function walk(blocks) {
        (blocks || []).forEach(function (b) {
          if (b.name === "styble/advanced-text") {
            var src = textSpecs[textIdx] || textSpecs[0] || {};
            textIdx++;
            var attrs = {
              advancedTextContent: textContentFromSpec(src),
              textHTMLTag: src.textHTMLTag || "p",
              subHeading: !!src.subHeading,
            };
            if (src.subHeading && src.subHeadingContent) {
              attrs.subHeadingContent = toRichTextValue(src.subHeadingContent);
              attrs.subHeadingPosition =
                src.subHeadingPosition === "bottom" ? "bottom" : "top";
              attrs.subHeadingHTMLTag = src.subHeadingHTMLTag || "h4";
            } else {
              attrs.subHeadingContent = "";
              attrs.subHeading = false;
              attrs.subHeadingPosition = "top";
            }
            if (attrs.advancedTextContent) {
              ed.updateBlockAttributes(b.clientId, attrs);
              applied++;
            }
          }
          if (b.innerBlocks && b.innerBlocks.length) {
            walk(b.innerBlocks);
          }
        });
      }
      walk(col.innerBlocks);
    });

    return { ok: applied > 0, clientId: sectionClientId, applied: applied };
  }

  /**
   * Apply content fields to advanced-text / buttons inside a Container.
   * When fieldsByColumn is provided, each column gets its own copy.
   */
  function applyContentToSection(sectionClientId, fields, fieldsByColumn) {
    fields = fields || {};
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var root = be.getBlock(sectionClientId);
    if (!root) {
      return { ok: false };
    }

    if (Array.isArray(fieldsByColumn) && fieldsByColumn.length) {
      var appliedMulti = 0;
      (root.innerBlocks || []).forEach(function (col, i) {
        var colFields = fieldsByColumn[i] || fieldsByColumn[0] || fields;
        function walkCol(blocks) {
          (blocks || []).forEach(function (b) {
            if (
              b.name === "styble/advanced-text" &&
              colFields.heading != null
            ) {
              ed.updateBlockAttributes(b.clientId, {
                advancedTextContent: toRichTextValue(colFields.heading),
                textHTMLTag: "p",
                subHeading: false,
                subHeadingContent: "",
              });
              appliedMulti++;
            }
            if (b.name === "styble/advanced-button" && colFields.cta != null) {
              ed.updateBlockAttributes(b.clientId, {
                labelText: toRichTextValue(colFields.cta),
              });
              appliedMulti++;
            }
            if (b.innerBlocks && b.innerBlocks.length) {
              walkCol(b.innerBlocks);
            }
          });
        }
        walkCol(col.innerBlocks);
      });
      return {
        ok: appliedMulti > 0,
        clientId: sectionClientId,
        applied: appliedMulti,
      };
    }

    var firstText = true;
    var applied = 0;
    function walk(blocks) {
      (blocks || []).forEach(function (b) {
        if (b.name === "styble/advanced-text" && firstText) {
          var attrs = {};
          var cur = b.attributes || {};
          if (fields.heading != null) {
            attrs.advancedTextContent = toRichTextValue(fields.heading);
          }
          if (fields.subHeading != null && String(fields.subHeading) !== "") {
            if (cur.subHeading) {
              attrs.subHeadingContent = toRichTextValue(fields.subHeading);
              attrs.subHeading = true;
              attrs.subHeadingPosition = "top";
              attrs.subHeadingHTMLTag = cur.subHeadingHTMLTag || "h4";
            }
          }
          if (Object.keys(attrs).length) {
            ed.updateBlockAttributes(b.clientId, attrs);
            applied++;
            firstText = false;
          }
        }
        if (b.name === "styble/advanced-button" && fields.cta != null) {
          ed.updateBlockAttributes(b.clientId, { labelText: fields.cta });
          applied++;
        }
        if (b.innerBlocks && b.innerBlocks.length) {
          walk(b.innerBlocks);
        }
      });
    }
    walk(root.innerBlocks);
    return { ok: applied > 0, clientId: sectionClientId };
  }

  /**
   * Normalize style patches so legacy keys map to Styble attrs.
   */
  function normalizeStylePatches(patches) {
    patches = Object.assign({}, patches || {});
    if (patches.headingColor && !patches.advancedTextColor) {
      patches.advancedTextColor = patches.headingColor;
    }
    delete patches.headingColor;
    if (patches.backgroundColor && !patches.sectionBg) {
      patches.sectionBg = {
        color: {
          style: "bgColor",
          transparent: "",
          solidColor: patches.backgroundColor,
          gradient:
            "linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)",
        },
        hover: {
          style: "bgColor",
          transparent: "",
          solidColor: "",
          gradient:
            "linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)",
        },
      };
    }
    delete patches.backgroundColor;
    return patches;
  }

  /**
   * Build Styble textFillBg / subHeadingBg object from a solid color.
   */
  function colorToTextFillBg(color) {
    return {
      color: {
        style: "bgColor",
        transparent: "",
        solidColor: color,
        gradient:
          "linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)",
      },
      hover: {
        style: "bgColor",
        transparent: "",
        solidColor: "",
        gradient:
          "linear-gradient(135deg,rgba(179,50,95,0.44) 0%,rgba(227,86,43,0.45) 100%)",
      },
    };
  }

  /**
   * Apply allowlisted style patches to selection / section — every Styble leaf
   * gets prompt background/color mapped to its own attrs.
   *
   * @param {Object} style   Sanitized style payload.
   * @param {Object} options { clientId, applyGlobal }
   */
  function applyStyle(style, options) {
    style = style || {};
    options = options || {};
    var be = select("core/block-editor");
    var ed = dispatch("core/block-editor");
    var sel = resolveSelection();
    var clientId = options.clientId || sel.leafClientId;
    var sectionId = options.sectionClientId || sel.sectionClientId;
    var applied = 0;

    var blockPatches = normalizeStylePatches(style.blockPatches);
    var sectionPatches = normalizeStylePatches(style.sectionPatches);
    var childTextPatches = normalizeStylePatches(style.childTextPatches);
    var byType = style.blockTypePatches || {};

    var block = clientId ? be.getBlock(clientId) : null;
    var blockName = block ? block.name : null;

    if (blockName === "styble/container") {
      sectionId = clientId;
    }

    function patchesForName(name, asSectionChild) {
      var raw = byType[name] ? Object.assign({}, byType[name]) : {};
      if (name === "styble/advanced-text") {
        if (childTextPatches.advancedTextColor && !raw.advancedTextColor) {
          raw.advancedTextColor = childTextPatches.advancedTextColor;
        }
        if (childTextPatches.textFillBg && !raw.textFillBg) {
          raw.textFillBg = childTextPatches.textFillBg;
        }
        if (blockPatches.advancedTextColor && !raw.advancedTextColor) {
          raw.advancedTextColor = blockPatches.advancedTextColor;
        }
        if (blockPatches.textFillBg && !raw.textFillBg) {
          raw.textFillBg = blockPatches.textFillBg;
        }
        // Styble Pro paints text via textFillBg (background-clip), not advancedTextColor alone.
        if (raw.advancedTextColor && !raw.textFillBg) {
          raw.textFillBg = colorToTextFillBg(raw.advancedTextColor);
        }
        if (raw.advancedTextColor && !raw.subHeadingBg) {
          raw.subHeadingBg = colorToTextFillBg(raw.advancedTextColor);
        }
        // Text box chrome uses Section Preferences (sectionBg / sectionPadding / border / radius).
        // Those are set only when the prompt names text — never strip them.
        // Drop legacy advancedTextBg / showBg if an older payload still sends them.
        if (asSectionChild) {
          delete raw.advancedTextBg;
          delete raw.showBg;
        }
      }
      if (name === "styble/icon-list") {
        // Parent attr is iconListTextcolor (lowercase c) — Styble Pro hook syncs to list items.
        if (raw.listTextColor && !raw.iconListTextcolor) {
          raw.iconListTextcolor = raw.listTextColor;
        }
        if (raw.listTextColorHover && !raw.iconListTextcolorHover) {
          raw.iconListTextcolorHover = raw.listTextColorHover;
        }
        if (raw.iconListTextcolor && !raw.iconListTextcolorHover) {
          raw.iconListTextcolorHover = raw.iconListTextcolor;
        }
        if (raw.iconListIconColor && !raw.iconListIconColorHover) {
          raw.iconListIconColorHover = raw.iconListIconColor;
        }
        // Only strip inherited container fill — keep list padding/border when prompt named the list.
        if (asSectionChild) {
          delete raw.iconListBg;
        }
      }
      if (name === "styble/icon-list-item") {
        if (raw.listTextColor && !raw.listTextColorHover) {
          raw.listTextColorHover = raw.listTextColor;
        }
      }
      return normalizeStylePatches(raw);
    }

    function applyToBlock(b, asSectionChild) {
      if (!b || !b.name) {
        return;
      }
      var patches = patchesForName(b.name, asSectionChild);
      if (patches && Object.keys(patches).length) {
        ed.updateBlockAttributes(b.clientId, patches);
        applied++;
      }
      // Nested Advanced Buttons → style each Advanced Button child.
      if (
        b.name === "styble/advanced-buttons" &&
        b.innerBlocks &&
        b.innerBlocks.length
      ) {
        b.innerBlocks.forEach(function (child) {
          applyToBlock(child, asSectionChild);
        });
        return;
      }
      // Icon List → style list + each Icon List Item (+ nested icon-picker).
      if (
        b.name === "styble/icon-list" &&
        b.innerBlocks &&
        b.innerBlocks.length
      ) {
        b.innerBlocks.forEach(function (child) {
          applyToBlock(child, asSectionChild);
        });
        return;
      }
      if (b.innerBlocks && b.innerBlocks.length) {
        b.innerBlocks.forEach(function (child) {
          applyToBlock(child, asSectionChild);
        });
      }
    }

    function walkAll(blocks, asSectionChild) {
      (blocks || []).forEach(function (b) {
        applyToBlock(b, asSectionChild);
      });
    }

    // Leaf selection (not Container): style that block + section when bg is section-level.
    if (
      clientId &&
      blockName &&
      blockName !== "styble/container" &&
      blockName !== COLUMN
    ) {
      var sectionHasBg = !!(
        sectionPatches &&
        sectionPatches.sectionBg &&
        sectionPatches.sectionBg.color &&
        sectionPatches.sectionBg.color.style !== "transparent"
      );

      if (sectionId && sectionPatches && Object.keys(sectionPatches).length) {
        ed.updateBlockAttributes(sectionId, sectionPatches);
        applied++;
      }

      if (sectionId && sectionHasBg) {
        // Colored section → style every leaf under it (text color, buttons, icons…).
        var sectionRoot = be.getBlock(sectionId);
        if (sectionRoot) {
          walkAll(sectionRoot.innerBlocks, true);
        }
      } else {
        // Leaf alone (or no section bg): apply type patches including text/button background.
        applyToBlock(block, false);
      }

      return {
        ok: applied > 0,
        clientId: sectionId || clientId,
        hasGlobalPreset: !!(style.globalPreset && style.globalPreset.colors),
        globalPreset: style.globalPreset || null,
      };
    }

    // Section / Container path.
    if (sectionId && sectionPatches && Object.keys(sectionPatches).length) {
      ed.updateBlockAttributes(sectionId, sectionPatches);
      applied++;
    }

    if (sectionId) {
      var root = be.getBlock(sectionId);
      if (root) {
        walkAll(root.innerBlocks, true);
      }
    } else if (clientId && block) {
      applyToBlock(block, false);
    }

    return {
      ok: applied > 0,
      clientId: sectionId || clientId,
      hasGlobalPreset: !!(style.globalPreset && style.globalPreset.colors),
      globalPreset: style.globalPreset || null,
    };
  }

  /**
   * Rebuild a minimal :root color CSS from presetColors (mirrors Styble generateRootCSS).
   */
  function rebuildRootCssFromColors(settings) {
    settings = settings || {};
    var vars = [];
    var bp = settings.breakpoint || {};
    var tablet =
      bp.tablet != null ? bp.tablet : bp.Tablet != null ? bp.Tablet : 1023;
    var mobile =
      bp.mobile != null ? bp.mobile : bp.Mobile != null ? bp.Mobile : 767;
    vars.push("--sp-styble-breakpoint-tablet: " + tablet + "px");
    vars.push("--sp-styble-breakpoint-mobile: " + mobile + "px");
    var colors = settings.colors || {};
    function pushList(list) {
      (list || []).forEach(function (item) {
        if (item && item.slug && item.color) {
          vars.push(
            "--styble-" + String(item.slug).toLowerCase() + ": " + item.color,
          );
        }
      });
    }
    pushList(colors.presetColors);
    pushList(colors.customColors);
    return ":root { " + vars.join("; ") + "; }";
  }

  /**
   * Merge AI global color preset into Styble global settings (manage_options).
   * Colors keys are Styble slugs: primary, text-color, heading-color, …
   */
  function applyGlobalPreset(globalPreset) {
    if (!globalPreset || !globalPreset.colors) {
      return Promise.reject(new Error("No global preset"));
    }
    var apiFetch = wp.apiFetch;
    return apiFetch({ path: "/styble/v2/get-global-settings" }).then(
      function (current) {
        current = current || {};
        var colors = Object.assign({}, current.colors || {});
        var presetColors = (colors.presetColors || []).map(function (c) {
          return Object.assign({}, c);
        });
        var slugMap = {
          primary: "primary",
          text: "text-color",
          "text-color": "text-color",
          heading: "heading-color",
          "heading-color": "heading-color",
          secondary: "secondary",
          border: "border-color",
          "border-color": "border-color",
          "light-neutral": "light-neutral",
          "dark-neutral": "dark-neutral",
        };
        Object.keys(globalPreset.colors).forEach(function (key) {
          var slug = slugMap[key] || key;
          var value = globalPreset.colors[key];
          if (!value || String(value).indexOf("var(") === 0) {
            return;
          }
          var found = false;
          presetColors = presetColors.map(function (c) {
            if (c.slug === slug) {
              found = true;
              return Object.assign({}, c, { color: value });
            }
            return c;
          });
          if (!found) {
            presetColors.push({ name: slug, slug: slug, color: value });
          }
        });
        colors.presetColors = presetColors;
        if (
          Array.isArray(colors.defaultColors) &&
          colors.defaultColors.length
        ) {
          colors.defaultColors = colors.defaultColors.map(function (c) {
            var match = presetColors.find(function (p) {
              return p.slug === c.slug;
            });
            return match ? Object.assign({}, c, { color: match.color }) : c;
          });
        }
        var payload = Object.assign({}, current, { colors: colors });
        payload.rootcss = rebuildRootCssFromColors(payload);
        return apiFetch({
          path: "/styble/v2/global-settings",
          method: "POST",
          data: payload,
        }).then(function (saved) {
          try {
            if (wp.data && wp.data.dispatch("styble/global-settings")) {
              wp.data
                .dispatch("styble/global-settings")
                .setSettings(
                  saved && typeof saved === "object" ? saved : payload,
                );
            }
          } catch (e) {
            /* store optional */
          }
          return saved;
        });
      },
    );
  }

  function confirmGlobalPreset(name) {
    return window.confirm(
      __("Apply AI colors to Styble Global Settings", "styble-ai") +
        (name ? " (“" + name + "”)?" : "?") +
        " " +
        __("This updates site-wide design tokens.", "styble-ai"),
    );
  }

  function applySectionStyle(clientId, style) {
    if (!style || !clientId) {
      return;
    }
    applyStyle(style, { clientId: clientId, sectionClientId: clientId });
  }

  /**
   * Insert page sections sequentially (Containers).
   *
   * @param {Object} page    Validated page JSON.
   * @param {Object} options { sectionIds?, placement }
   */
  function insertPage(page, options) {
    options = options || {};
    page = page || {};
    var sections = Array.isArray(page.sections) ? page.sections : [];
    var filterIds = options.sectionIds;
    if (Array.isArray(filterIds) && filterIds.length) {
      var want = {};
      filterIds.forEach(function (id) {
        want[id] = true;
      });
      sections = sections.filter(function (s) {
        return s && want[s.id];
      });
    }
    if (!sections.length) {
      return { ok: false, reason: "no-sections", clientIds: [] };
    }

    var placement = options.placement || "end";
    var clientIds = [];
    var lastId = null;

    sections.forEach(function (section, idx) {
      var layout = section.layout || section;
      var place = idx === 0 ? placement : "after-selection";
      if (lastId) {
        dispatch("core/block-editor").selectBlock(lastId);
      }
      var id = insertLayout(layout, place);
      if (id) {
        clientIds.push(id);
        lastId = id;
        if (section.style) {
          applySectionStyle(id, section.style);
        }
      }
    });

    if (lastId) {
      dispatch("core/block-editor").selectBlock(lastId);
    }

    return {
      ok: clientIds.length > 0,
      clientIds: clientIds,
      title: page.title || "",
    };
  }

  /**
   * Insert only checked outline sections.
   */
  function insertPageSections(page, sectionIds, options) {
    options = options || {};
    return insertPage(
      page,
      Object.assign({}, options, {
        sectionIds: sectionIds,
        placement: options.placement || "after-selection",
      }),
    );
  }

  /**
   * Replace selected Container from one outline card.
   *
   * @param {Object} page    Page JSON.
   * @param {Object} options { outlineId, sectionClientId, confirmed }
   */
  function updatePageSection(page, options) {
    options = options || {};
    page = page || {};
    var outlineId = options.outlineId || options.sectionId;
    var sections = Array.isArray(page.sections) ? page.sections : [];
    var card = null;
    for (var i = 0; i < sections.length; i++) {
      if (sections[i] && sections[i].id === outlineId) {
        card = sections[i];
        break;
      }
    }
    if (!card) {
      return { ok: false, reason: "no-outline" };
    }

    var layout = card.layout || card;
    var result = updateLayout(layout, {
      sectionClientId: options.sectionClientId,
      confirmed: options.confirmed,
      force: options.force,
    });
    if (result && result.ok && card.style && result.clientId) {
      applySectionStyle(result.clientId, card.style);
    }
    if (result && result.ok) {
      result.outlineId = outlineId;
      result.label = card.label || outlineId;
    }
    return result;
  }

  window.stybleAi = {
    TYPE_MAP: TYPE_MAP,
    LAYOUT_ROWS: LAYOUT_ROWS,
    resolveSelection: resolveSelection,
    resolveLayoutId: resolveLayoutId,
    looksLikeMultiColumnLayout: looksLikeMultiColumnLayout,
    buildLayoutBlocks: buildLayoutBlocks,
    insertLayout: insertLayout,
    updateLayout: updateLayout,
    insertPage: insertPage,
    insertPageSections: insertPageSections,
    updatePageSection: updatePageSection,
    planFromPrompt: planFromPrompt,
    insertInfoBox: insertInfoBox,
    applyContent: applyContent,
    applyContentToSection: applyContentToSection,
    applyLayoutTextsToSection: applyLayoutTextsToSection,
    applyStyle: applyStyle,
    applyGlobalPreset: applyGlobalPreset,
    confirmGlobalPreset: confirmGlobalPreset,
    getInfoBoxSnapshot: getInfoBoxSnapshot,
    confirmReplaceSection: confirmReplaceSection,
    isAllowedType: isAllowedType,
    isDynamicContentBound: isDynamicContentBound,
    getLayout: getLayout,
  };
})(window.wp, window);
