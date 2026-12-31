/**
 * Admin panel interactions and real-time pricing card live preview.
 *
 * Loaded exclusively on the Negin Pricing Cards admin screen (never on the
 * frontend). Handles shortcode clipboard copying with a plain-HTTP fallback,
 * editor tabs, theme/device preview toggles, color presets, repeatable plan and
 * feature accordions, WordPress Media Library picking, and live CSS/HTML rendering.
 *
 * @project   Negin Pricing Cards
 * @author    Mahziyar azimzadeh
 * @copyright Copyright (c) 2026 Mahziyar azimzadeh
 * @repo      https://github.com/mahziyar-azz/negin-pricing-cards
 */
(function () {
	'use strict';

	const data = window.npcAdminData || { gems: {}, fonts: {}, presets: {} };

	/**
	 * Copy text to the clipboard across both HTTPS and plain HTTP origins.
	 *
	 * Uses the modern Clipboard API only when `window.isSecureContext` is true;
	 * otherwise falls back to a hidden `<textarea>` and `document.execCommand('copy')`.
	 *
	 * @param {string} text Text to copy.
	 * @returns {Promise<boolean>} True if the copy succeeded.
	 */
	async function copyTextToClipboard(text) {
		if (navigator.clipboard && window.isSecureContext) {
			try {
				await navigator.clipboard.writeText(text);
				return true;
			} catch {
				// Fall through to execCommand fallback
			}
		}
		const textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.setAttribute('readonly', '');
		textarea.style.position = 'fixed';
		textarea.style.top = '-9999px';
		textarea.style.left = '-9999px';
		document.body.appendChild(textarea);
		textarea.select();
		textarea.setSelectionRange(0, text.length);
		let ok = false;
		try {
			ok = document.execCommand('copy');
		} catch {
			ok = false;
		}
		document.body.removeChild(textarea);
		return ok;
	}

	// Shortcode copy buttons (works on both dashboard & editor)
	document.addEventListener('click', async (event) => {
		const copyBtn = event.target.closest('.npc-copy-btn');
		if (!copyBtn) return;
		const text = copyBtn.getAttribute('data-copy-text') || '';
		if (!text) return;
		const orig = copyBtn.textContent;
		const ok = await copyTextToClipboard(text);
		copyBtn.textContent = ok ? 'کپی شد!' : 'خطا';
		setTimeout(() => {
			copyBtn.textContent = orig;
		}, 1500);
	});

	const form = document.getElementById('npc-editor-form');
	if (!form) return;

	const plansList = document.getElementById('npc-plans-list');
	const addPlanBtn = document.getElementById('npc-add-plan');
	const planTemplate = document.getElementById('npc-plan-template');
	const previewStage = document.getElementById('npc-preview-stage');
	const previewRoot = document.getElementById('npc-live-preview');

	let previewTheme = 'light';

	// Tabs
	form.querySelectorAll('.npc-tab').forEach((tab) => {
		tab.addEventListener('click', () => {
			const target = tab.getAttribute('data-tab');
			form.querySelectorAll('.npc-tab').forEach((t) => t.classList.toggle('is-active', t === tab));
			form.querySelectorAll('.npc-tab-panel').forEach((p) => {
				p.classList.toggle('is-active', p.getAttribute('data-panel') === target);
			});
		});
	});

	// Preview theme & device toggles
	document.querySelectorAll('[data-preview-theme]').forEach((btn) => {
		btn.addEventListener('click', () => {
			previewTheme = btn.getAttribute('data-preview-theme') || 'light';
			document.querySelectorAll('[data-preview-theme]').forEach((b) => b.classList.toggle('is-active', b === btn));
			if (previewStage) {
				previewStage.classList.toggle('is-light', previewTheme === 'light');
				previewStage.classList.toggle('is-dark', previewTheme === 'dark');
			}
			renderPreview();
		});
	});

	document.querySelectorAll('[data-preview-device]').forEach((btn) => {
		btn.addEventListener('click', () => {
			const dev = btn.getAttribute('data-preview-device') || 'desktop';
			document.querySelectorAll('[data-preview-device]').forEach((b) => b.classList.toggle('is-active', b === btn));
			if (previewStage) {
				previewStage.classList.toggle('is-desktop', dev === 'desktop');
				previewStage.classList.toggle('is-mobile', dev === 'mobile');
			}
		});
	});

	// Color presets
	form.querySelectorAll('.npc-preset-btn').forEach((btn) => {
		btn.addEventListener('click', () => {
			const key = btn.getAttribute('data-preset');
			const preset = key && data.presets ? data.presets[key] : null;
			if (!preset || !preset.colors) return;
			['light', 'dark'].forEach((mode) => {
				const palette = preset.colors[mode] || {};
				Object.keys(palette).forEach((token) => {
					const input = form.querySelector(`[data-color-mode="${mode}"][data-color-token="${token}"]`);
					if (input) {
						input.value = palette[token];
						const code = input.parentElement?.querySelector('code');
						if (code) code.textContent = palette[token];
					}
				});
			});
			renderPreview();
		});
	});

	/**
	 * Reindex all plan and nested feature input `name` attributes sequentially
	 * so PHP receives contiguous zero-based arrays after add, move, or remove actions.
	 *
	 * @returns {void}
	 */
	function reindexAll() {
		if (!plansList) return;
		plansList.querySelectorAll('[data-plan-item]').forEach((planEl, pIdx) => {
			planEl.querySelectorAll('[data-field]').forEach((field) => {
				const key = field.getAttribute('data-field');
				field.setAttribute('name', `npc_variation[plans][${pIdx}][${key}]`);
			});
			planEl.querySelectorAll('[data-feat-row]').forEach((featEl, fIdx) => {
				const inc = featEl.querySelector('[data-feat-included]');
				const txt = featEl.querySelector('[data-feat-text]');
				if (inc) inc.setAttribute('name', `npc_variation[plans][${pIdx}][features][${fIdx}][included]`);
				if (txt) txt.setAttribute('name', `npc_variation[plans][${pIdx}][features][${fIdx}][text]`);
			});
		});
	}

	/**
	 * Build a DOM element for a new repeatable feature row inside a plan accordion.
	 *
	 * @param {number} pIdx Plan index.
	 * @param {number} fIdx Feature index within the plan.
	 * @returns {HTMLDivElement} Feature row element.
	 */
	function createFeatureRow(pIdx, fIdx) {
		const row = document.createElement('div');
		row.className = 'npc-feat-row is-on';
		row.setAttribute('data-feat-row', '');
		row.innerHTML =
			'<button type="button" class="npc-feat-toggle" data-feat-action="toggle" title="تغییر وضعیت دارد / ندارد">✓</button>' +
			`<input type="hidden" data-feat-included name="npc_variation[plans][${pIdx}][features][${fIdx}][included]" value="1">` +
			`<input type="text" data-feat-text name="npc_variation[plans][${pIdx}][features][${fIdx}][text]" value="" placeholder="متن ویژگی جدید...">` +
			'<button type="button" class="button button-small" data-feat-action="up" title="بالا">↑</button>' +
			'<button type="button" class="button button-small" data-feat-action="down" title="پایین">↓</button>' +
			'<button type="button" class="button button-small npc-btn-danger" data-feat-action="remove" title="حذف">×</button>';
		return row;
	}

	// Add new plan
	if (addPlanBtn && plansList && planTemplate) {
		addPlanBtn.addEventListener('click', () => {
			const nextIdx = plansList.querySelectorAll('[data-plan-item]').length;
			const html = planTemplate.innerHTML.replaceAll('__P__', String(nextIdx));
			const tmp = document.createElement('div');
			tmp.innerHTML = html.trim();
			const node = tmp.firstElementChild;
			if (!node) return;
			plansList.appendChild(node);
			reindexAll();
			renderPreview();
		});
	}

	// Plan & feature delegated click actions
	if (plansList) {
		plansList.addEventListener('click', (event) => {
			// Media picker
			const mediaBtn = event.target.closest('.npc-media-btn');
			if (mediaBtn && window.wp && window.wp.media) {
				const input = mediaBtn.parentElement?.querySelector('input[data-field="icon_custom"]');
				const frame = window.wp.media({
					title: 'انتخاب آیکون دلخواه کارت',
					button: { text: 'استفاده از این تصویر' },
					multiple: false,
				});
				frame.on('select', () => {
					const att = frame.state().get('selection').first().toJSON();
					if (input && att.url) {
						input.value = att.url;
						renderPreview();
					}
				});
				frame.open();
				return;
			}

			// Add feature
			const addFeatBtn = event.target.closest('[data-feat-add]');
			if (addFeatBtn) {
				const planEl = addFeatBtn.closest('[data-plan-item]');
				const featList = planEl?.querySelector('[data-features-list]');
				if (planEl && featList) {
					const pIdx = Array.from(plansList.children).indexOf(planEl);
					const fIdx = featList.children.length;
					const row = createFeatureRow(pIdx, fIdx);
					featList.appendChild(row);
					row.querySelector('[data-feat-text]')?.focus();
					reindexAll();
					renderPreview();
				}
				return;
			}

			// Feature actions
			const featBtn = event.target.closest('[data-feat-action]');
			if (featBtn) {
				const row = featBtn.closest('[data-feat-row]');
				const featList = row?.parentElement;
				if (!row || !featList) return;
				const action = featBtn.getAttribute('data-feat-action');
				if (action === 'toggle') {
					const hidden = row.querySelector('[data-feat-included]');
					const nowOn = hidden && hidden.value === '1';
					if (hidden) hidden.value = nowOn ? '0' : '1';
					row.classList.toggle('is-on', !nowOn);
					row.classList.toggle('is-off', nowOn);
					featBtn.textContent = nowOn ? '×' : '✓';
				} else if (action === 'up' && row.previousElementSibling) {
					featList.insertBefore(row, row.previousElementSibling);
					reindexAll();
				} else if (action === 'down' && row.nextElementSibling) {
					featList.insertBefore(row.nextElementSibling, row);
					reindexAll();
				} else if (action === 'remove') {
					row.remove();
					reindexAll();
				}
				renderPreview();
				return;
			}

			// Plan actions
			const planBtn = event.target.closest('[data-plan-action]');
			if (!planBtn) return;
			const planEl = planBtn.closest('[data-plan-item]');
			if (!planEl) return;
			const action = planBtn.getAttribute('data-plan-action');

			if (action === 'toggle') {
				const isOpen = planEl.classList.toggle('is-open');
				planBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
			} else if (action === 'up' && planEl.previousElementSibling) {
				plansList.insertBefore(planEl, planEl.previousElementSibling);
				reindexAll();
				renderPreview();
			} else if (action === 'down' && planEl.nextElementSibling) {
				plansList.insertBefore(planEl.nextElementSibling, planEl);
				reindexAll();
				renderPreview();
			} else if (action === 'duplicate') {
				const clone = planEl.cloneNode(true);
				clone.classList.add('is-open');
				const idEl = clone.querySelector('[data-field="id"]');
				if (idEl) idEl.value = '';
				plansList.insertBefore(clone, planEl.nextElementSibling);
				reindexAll();
				renderPreview();
			} else if (action === 'remove') {
				if (confirm('این کارت حذف شود؟')) {
					planEl.remove();
					reindexAll();
					renderPreview();
				}
			}
		});
	}

	// Highlight selected layout card
	form.querySelectorAll('input[name="npc_variation[layout]"]').forEach((radio) => {
		radio.addEventListener('change', () => {
			form.querySelectorAll('.npc-layout-option').forEach((lbl) => {
				lbl.classList.toggle('is-selected', lbl.contains(radio) && radio.checked);
			});
			renderPreview();
		});
	});

	/**
	 * Escape untrusted text before inserting into preview HTML templates.
	 *
	 * @param {*} str Value to escape.
	 * @returns {string} HTML-escaped string.
	 */
	function escHtml(str) {
		return String(str ?? '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	/**
	 * Convert a hex color and opacity percentage (0..100) into a CSS `rgba()` string.
	 *
	 * @param {string} hex     Hex color value (`#RGB` or `#RRGGBB`).
	 * @param {number|string} opacity Opacity percentage (0-100).
	 * @returns {string} CSS `rgba()` color.
	 */
	function hexToRgba(hex, opacity) {
		let h = String(hex || '#f98866').replace('#', '').trim();
		if (h.length === 3) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
		if (h.length !== 6) h = 'f98866';
		const r = parseInt(h.slice(0, 2), 16);
		const g = parseInt(h.slice(2, 4), 16);
		const b = parseInt(h.slice(4, 6), 16);
		return `rgba(${r}, ${g}, ${b}, ${(Math.max(0, Math.min(100, Number(opacity) || 0)) / 100).toFixed(2)})`;
	}

	/**
	 * Collect all color picker values for a given palette mode (`light` or `dark`).
	 *
	 * @param {string} mode Palette mode key.
	 * @returns {Record<string, string>} Token-to-hex map.
	 */
	function getColorPalette(mode) {
		const out = {};
		form.querySelectorAll(`[data-color-mode="${mode}"]`).forEach((inp) => {
			out[inp.getAttribute('data-color-token')] = inp.value;
		});
		return out;
	}

	/**
	 * Read current typography, weight, sizing, radius, glow, and ribbon controls.
	 *
	 * @returns {Record<string, string>} Current typography state.
	 */
	function getTypo() {
		const getVal = (sel, fallback) => {
			const el = form.querySelector(sel);
			return el ? el.value : fallback;
		};
		return {
			title_font: getVal('[data-live-typo="title_font"]', 'iransans'),
			title_weight: getVal('[data-live-typo="title_weight"]', '700'),
			price_font: getVal('[data-live-typo="price_font"]', 'iransans'),
			price_weight: getVal('[data-live-typo="price_weight"]', '900'),
			unit_weight: getVal('[data-live-typo="unit_weight"]', '500'),
			body_font: getVal('[data-live-typo="body_font"]', 'iransans'),
			body_weight: getVal('[data-live-typo="body_weight"]', '400'),
			button_font: getVal('[data-live-typo="button_font"]', 'iransans'),
			button_weight: getVal('[data-live-typo="button_weight"]', '700'),
			title_size: getVal('[data-live-range="title_size"]', '18'),
			price_size: getVal('[data-live-range="price_size"]', '34'),
			body_size: getVal('[data-live-range="body_size"]', '14'),
			button_size: getVal('[data-live-range="button_size"]', '15'),
			ribbon_size: getVal('[data-live-range="ribbon_size"]', '13'),
			icon_size: getVal('[data-live-range="icon_size"]', '96'),
			card_radius: getVal('[data-live-range="card_radius"]', '22'),
			inner_radius: getVal('[data-live-range="inner_radius"]', '18'),
			border_width: getVal('[data-live-range="border_width"]', '2'),
			glow_opacity: getVal('[data-live-range="glow_opacity"]', '35'),
			ribbon_position: getVal('[data-live="ribbon_position"]', 'right'),
		};
	}

	const checkSvg = '<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.2 8.4L6.4 11.6L12.8 4.8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	const crossSvg = '<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4.5 4.5L11.5 11.5M11.5 4.5L4.5 11.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
	const arrowSvg = '<svg class="npc-cta-arrow" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M15.5 10H4.5M9.5 15L4.5 10L9.5 5" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/></svg>';

	/**
	 * Render the scoped CSS variables and HTML markup for the live preview stage.
	 * Also syncs each plan accordion's summary title/price and custom icon row visibility.
	 *
	 * @returns {void}
	 */
	function renderPreview() {
		if (!previewRoot || !plansList) return;

		const light = getColorPalette('light');
		const dark = getColorPalette('dark');
		const typo = getTypo();
		const layoutEl = form.querySelector('input[name="npc_variation[layout]"]:checked');
		const layout = layoutEl ? layoutEl.value : 'boxed_features';
		const cols = Number(form.querySelector('[data-live="columns"]')?.value || 3);
		const showHeader = !!form.querySelector('[data-live="show_header"]')?.checked;
		const showFooter = !!form.querySelector('[data-live="show_footer_note"]')?.checked;
		const eyebrow = form.querySelector('[data-live="section_eyebrow"]')?.value || '';
		const secTitle = form.querySelector('[data-live="section_title"]')?.value || '';
		const secSub = form.querySelector('[data-live="section_subtitle"]')?.value || '';
		const footerNote = form.querySelector('[data-live="footer_note"]')?.value || '';

		const fStack = (k) => (data.fonts && data.fonts[k] ? data.fonts[k].stack : 'inherit');

		const buildVars = (c) =>
			`--npc-card-bg:${c.card_bg};--npc-card-border:${c.card_border};--npc-inner-bg:${c.inner_bg};` +
			`--npc-inner-border:${c.inner_border};--npc-inner-glow:${hexToRgba(c.inner_glow, typo.glow_opacity)};` +
			`--npc-title-color:${c.title_color};--npc-price-color:${c.price_color};--npc-muted-color:${c.muted_color};` +
			`--npc-text-color:${c.text_color};--npc-off-text-color:${c.off_text_color};` +
			`--npc-check-bg:${c.check_bg};--npc-check-fg:${c.check_fg};--npc-cross-bg:${c.cross_bg};--npc-cross-fg:${c.cross_fg};` +
			`--npc-ribbon-bg:${c.ribbon_bg};--npc-ribbon-fold:${c.ribbon_fold};--npc-ribbon-text:${c.ribbon_text};` +
			`--npc-btn-bg:${c.btn_bg};--npc-btn-hover-bg:${c.btn_hover_bg};--npc-btn-text:${c.btn_text};` +
			`--npc-font-title:${fStack(typo.title_font)};--npc-font-price:${fStack(typo.price_font)};--npc-font-body:${fStack(typo.body_font)};--npc-font-btn:${fStack(typo.button_font)};` +
			`--npc-weight-title:${typo.title_weight};--npc-weight-price:${typo.price_weight};--npc-weight-unit:${typo.unit_weight};--npc-weight-body:${typo.body_weight};--npc-weight-btn:${typo.button_weight};` +
			`--npc-size-title:${typo.title_size}px;--npc-size-price:${typo.price_size}px;--npc-size-body:${typo.body_size}px;--npc-size-btn:${typo.button_size}px;--npc-size-ribbon:${typo.ribbon_size}px;` +
			`--npc-card-radius:${typo.card_radius}px;--npc-inner-radius:${typo.inner_radius}px;--npc-border-width:${typo.border_width}px;--npc-icon-size:${typo.icon_size}px;`;

		const styleCss =
			`.npc-live-scope{${buildVars(light)}}` +
			`.npc-live-scope.npc-theme-dark{${buildVars(dark)}}`;

		let html = `<style>${styleCss}</style>`;
		html += `<section class="npc-wrap npc-live-scope npc-layout-${escHtml(layout)} npc-cols-${cols} npc-theme-${escHtml(previewTheme)} npc-ribbon-${escHtml(typo.ribbon_position)}" dir="rtl">`;

		if (showHeader) {
			html += '<header class="npc-section-header">';
			if (eyebrow.trim()) html += `<span class="npc-section-eyebrow">${escHtml(eyebrow)}</span>`;
			if (secTitle.trim()) html += `<h2 class="npc-section-title">${escHtml(secTitle)}</h2>`;
			if (secSub.trim()) html += `<p class="npc-section-subtitle">${escHtml(secSub)}</p>`;
			html += '</header>';
		}

		html += '<div class="npc-grid">';
		plansList.querySelectorAll('[data-plan-item]').forEach((planEl) => {
			const val = (f) => planEl.querySelector(`[data-field="${f}"]`)?.value || '';
			const checked = (f) => !!planEl.querySelector(`[data-field="${f}"]`)?.checked;

			const title = val('title');
			const iconType = val('icon_type');
			const iconCustom = val('icon_custom');
			const price = val('price');
			const oldPrice = val('old_price');
			const unit = val('unit');
			const desc = val('description');
			const ribbonText = val('ribbon_text');
			const hasRibbon = checked('ribbon_enabled') && ribbonText.trim() !== '';
			const featured = checked('is_featured');
			const accent = val('accent_color').trim();
			const btnText = val('button_text');

			const sumTitle = planEl.querySelector('[data-plan-summary-title]');
			const sumPrice = planEl.querySelector('[data-plan-summary-price]');
			if (sumTitle) sumTitle.textContent = title.trim() || 'طرح بدون نام';
			if (sumPrice) sumPrice.textContent = price.trim();

			const customRow = planEl.querySelector('[data-custom-icon-row]');
			if (customRow) customRow.style.display = iconType === 'custom' ? '' : 'none';

			const cardStyle = /^#[0-9a-f]{3,6}$/i.test(accent)
				? ` style="--npc-card-border:${escHtml(accent)};--npc-inner-glow:${hexToRgba(accent, typo.glow_opacity)};"`
				: '';

			let featHtml = '';
			const featRows = planEl.querySelectorAll('[data-feat-row]');
			if (featRows.length) {
				featHtml += '<ul class="npc-features">';
				featRows.forEach((fr) => {
					const fText = fr.querySelector('[data-feat-text]')?.value || '';
					if (!fText.trim()) return;
					const isOn = fr.querySelector('[data-feat-included]')?.value === '1';
					featHtml += `<li class="npc-feature-item ${isOn ? 'is-on' : 'is-off'}">` +
						`<span class="npc-feature-icon" aria-hidden="true">${isOn ? checkSvg : crossSvg}</span>` +
						`<span class="npc-feature-text">${escHtml(fText)}</span></li>`;
				});
				featHtml += '</ul>';
			}

			let iconHtml = '';
			if (iconType === 'custom' && iconCustom.trim()) {
				iconHtml = `<div class="npc-icon-wrap"><img class="npc-icon-img" src="${escHtml(iconCustom)}" alt="" width="${typo.icon_size}" height="${typo.icon_size}"></div>`;
			} else if (iconType !== 'none' && data.gems && data.gems[iconType]) {
				iconHtml = `<div class="npc-icon-wrap"><img class="npc-icon-img" src="${escHtml(data.gems[iconType]['256'])}" alt="" width="${typo.icon_size}" height="${typo.icon_size}"></div>`;
			}

			let mainHtml = '';
			if (layout === 'boxed_description') {
				if (desc.trim()) mainHtml += `<div class="npc-inner-box"><p class="npc-description">${escHtml(desc)}</p></div>`;
				if (featHtml) mainHtml += `<div class="npc-features-wrap">${featHtml}</div>`;
			} else if (layout === 'unified_box') {
				mainHtml += '<div class="npc-inner-box">';
				if (desc.trim()) mainHtml += `<p class="npc-description">${escHtml(desc)}</p>`;
				mainHtml += featHtml + '</div>';
			} else {
				if (featHtml) mainHtml += `<div class="npc-inner-box">${featHtml}</div>`;
			}

			html += `<article class="npc-card${featured ? ' is-featured' : ''}"${cardStyle}>`;
			if (hasRibbon) html += `<div class="npc-ribbon">${escHtml(ribbonText)}</div>`;
			html += `<div class="npc-card-top"><h3 class="npc-card-title">${escHtml(title)}</h3></div>`;
			html += iconHtml;
			html += '<div class="npc-price-block">';
			if (oldPrice.trim()) html += `<span class="npc-old-price">${escHtml(oldPrice)}</span>`;
			html += `<div class="npc-price-row"><span class="npc-price-value">${escHtml(price)}</span>`;
			if (unit.trim()) html += `<span class="npc-price-unit">${escHtml(unit)}</span>`;
			html += '</div></div>';
			html += `<div class="npc-card-main">${mainHtml}</div>`;
			if (btnText.trim()) html += `<div class="npc-cta-wrap"><span class="npc-cta"><span>${escHtml(btnText)}</span>${arrowSvg}</span></div>`;
			html += '</article>';
		});
		html += '</div>';

		if (showFooter && footerNote.trim()) {
			html += `<p class="npc-footer-note">${escHtml(footerNote)}</p>`;
		}
		html += '</section>';

		previewRoot.innerHTML = html;
	}

	// Listen to all input & change events on the editor form
	let rafPending = false;
	const schedulePreview = () => {
		if (rafPending) return;
		rafPending = true;
		requestAnimationFrame(() => {
			rafPending = false;
			renderPreview();
		});
	};

	form.addEventListener('input', (event) => {
		const target = event.target;
		if (target.matches('[data-color-mode]')) {
			const code = target.parentElement?.querySelector('code');
			if (code) code.textContent = target.value;
		}
		if (target.matches('[data-live-range]')) {
			const key = target.getAttribute('data-live-range');
			const unit = target.getAttribute('data-unit') || '';
			const out = form.querySelector(`[data-range-out="${key}"]`);
			if (out) out.textContent = target.value + unit;
		}
		schedulePreview();
	});

	form.addEventListener('change', schedulePreview);

	// Initial sync
	renderPreview();
})();
