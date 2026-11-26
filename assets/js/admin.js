(function ($) {
	'use strict';

	function uuid4() {
		if (window.crypto && window.crypto.randomUUID) return window.crypto.randomUUID();
		return 'crc-' + Date.now() + '-' + Math.floor(Math.random() * 1000000);
	}

	function readRepeater($wrap) {
		const out = [];
		$wrap.find('.crc-item').each(function () {
			const row = {};
			$(this).find('.crc-field').each(function () {
				const key = $(this).data('field');
				if (!key) return;
				row[key] = $(this).val();
			});
			out.push(row);
		});
		return out;
	}

	function writeHidden() {
		$('.crc-step').each(function () {
			const values = $(this).find('.crc-step-materials-select').val() || [];
			$(this).find('input.crc-field[data-field="materials_used_json"]').val(JSON.stringify(values));
		});
		$('#crc-materials-json').val(JSON.stringify(readRepeater($('#crc-materials'))));
		$('#crc-steps-json').val(JSON.stringify(readRepeater($('#crc-steps'))));
	}

	function nextIndex($wrap) {
		const last = $wrap.find('.crc-item').last();
		if (!last.length) return 0;
		const idx = parseInt(last.data('index'), 10);
		return Number.isNaN(idx) ? 0 : idx + 1;
	}

	function currentMaterialOptions() {
		const options = [];
		$('#crc-materials .crc-material').each(function () {
			const id = $(this).find('input.crc-field[data-field="id"]').val() || '';
			if (!id) return;
			const brand = $(this).find('input.crc-field[data-field="brand"]').val() || '';
			const name = $(this).find('input.crc-field[data-field="name"]').val() || '';
			const role = $(this).find('input.crc-field[data-field="role"]').val() || '';
			const label = [role ? '[' + role + ']' : '', brand, name].filter(Boolean).join(' ').trim() || id;
			options.push({ id, label });
		});
		return options;
	}

	function syncStepMaterialSelects() {
		const options = currentMaterialOptions();
		$('.crc-step-materials-select').each(function () {
			const $select = $(this);
			const selected = $select.val() || [];
			$select.empty();
			options.forEach(function (opt) {
				const $option = $('<option></option>').val(opt.id).text(opt.label);
				if (selected.indexOf(opt.id) !== -1) $option.prop('selected', true);
				$select.append($option);
			});
		});
	}

	function esc(str) {
		return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
	}

	function unitOptions() {
		const groups = (window.crcAdmin && window.crcAdmin.units) || {};
		let html = '';
		Object.keys(groups).forEach(function (group) {
			html += '<optgroup label="' + esc(group) + '">';
			Object.keys(groups[group]).forEach(function (key) {
				html += '<option value="' + esc(key) + '"' + (key === 'g' ? ' selected' : '') + '>' + esc(groups[group][key]) + '</option>';
			});
			html += '</optgroup>';
		});
		return html || '<option value="g">g</option>';
	}

	function materialTemplate(idx) {
		const id = uuid4();
		return (
			'<div class="crc-item crc-material" data-index="' + idx + '" data-material-id="' + id + '">' +
				'<div class="crc-grid">' +
					'<input type="hidden" class="crc-field" data-field="id" value="' + id + '" />' +
					'<div class="crc-material-linker crc-wide">' +
						'<input type="text" class="crc-field" data-field="library_id" value="" placeholder="Linked library material ID (optional)" />' +
						'<button type="button" class="button crc-link-material">Find in library</button>' +
						'<span class="description">Optional. Linking enables substitutes and keeps names consistent.</span>' +
					'</div>' +
					'<select class="crc-field" data-field="kind"><option value="material">Material</option><option value="equipment">Equipment</option></select>' +
					'<input type="text" class="crc-field" data-field="area" placeholder="section (e.g. base layer, shell, filling)" />' +
					'<input type="text" class="crc-field" data-field="role" placeholder="role (e.g. resin, hardener, pigment, main yarn)" />' +
					'<input type="text" class="crc-field" data-field="brand" placeholder="brand or maker" />' +
					'<input type="text" class="crc-field" data-field="range" placeholder="range or line" />' +
					'<input type="text" class="crc-field" data-field="name" placeholder="name" />' +
					'<input type="text" class="crc-field" data-field="spec" placeholder="size, grade or batch (e.g. 4 mm, dye lot 12)" />' +
					'<input type="text" class="crc-field" data-field="code" placeholder="colour code or SKU (optional)" />' +
					'<input type="text" class="crc-field crc-hex" data-field="hex" placeholder="#rrggbb colour swatch (optional)" />' +
					'<input type="number" min="0" step="0.01" class="crc-field" data-field="calc_amount" placeholder="amount for the yield above" />' +
					'<select class="crc-field" data-field="calc_unit">' + unitOptions() + '</select>' +
					'<input type="text" class="crc-field" data-field="mix" placeholder="preparation or ratio note (follow the data sheet)" />' +
					'<input type="text" class="crc-field crc-wide" data-field="notes" placeholder="notes (substitutes, finish, where it worked well)" />' +
					'<input type="url" class="crc-field crc-wide" data-field="url" placeholder="link to buy (shop or affiliate link, optional)" />' +
				'</div>' +
				'<button type="button" class="button-link crc-remove">' + esc((window.crcAdmin && window.crcAdmin.strings && window.crcAdmin.strings.remove) || 'Remove') + '</button>' +
			'</div>'
		);
	}

	function stepTemplate(idx) {
		const s = (window.crcAdmin && window.crcAdmin.strings) || {};
		return (
			'<div class="crc-item crc-step" data-index="' + idx + '">' +
				'<div class="crc-grid">' +
					'<input type="text" class="crc-field" data-field="group" placeholder="group (Prep, Mix, Pour, Cure, Finish…)" />' +
					'<input type="text" class="crc-field crc-wide" data-field="title" placeholder="step title" />' +
					'<textarea class="crc-field crc-wide" data-field="body" rows="3" placeholder="what you actually did, and anything that went wrong"></textarea>' +
					'<input type="hidden" class="crc-field" data-field="materials_used_json" value="[]" />' +
					'<div class="crc-step-materials crc-wide">' +
						'<label><strong>Linked materials used</strong></label>' +
						'<select class="crc-step-materials-select" multiple size="4"></select>' +
						'<span class="description">Hold Ctrl/Cmd to select more than one.</span>' +
					'</div>' +
					'<input type="text" class="crc-field" data-field="techniques" placeholder="techniques or stitches (comma list)" />' +
					'<input type="text" class="crc-field" data-field="time" placeholder="working time (e.g. 10m, 1h 30m)" />' +
					'<input type="text" class="crc-field" data-field="wait" placeholder="wait, cure or rest time (e.g. 24h)" />' +
					'<input type="text" class="crc-field" data-field="temp" placeholder="temperature (e.g. 180 °C, room temperature)" />' +
					'<input type="text" class="crc-field" data-field="tools" placeholder="tools for this step (e.g. 4 mm hook, silicone mould)" />' +
					'<div class="crc-media" data-crc-media="1">' +
						'<input type="hidden" class="crc-field" data-field="media_id" value="" />' +
						'<div class="crc-media__preview"><span class="crc-media__empty">No step image</span></div>' +
						'<button type="button" class="button crc-media-select">' + esc(s.select_image || 'Select image') + '</button>' +
						'<button type="button" class="button crc-media-remove">' + esc(s.remove_image || 'Remove image') + '</button>' +
					'</div>' +
				'</div>' +
				'<button type="button" class="button-link crc-remove">' + esc(s.remove || 'Remove') + '</button>' +
			'</div>'
		);
	}

	// Show the "this craft usually needs safety info" hint for the craft types that flag it.
	$(document).on('change', '#crc_craft_type', function () {
		const needs = $(this).find('option:selected').data('safety') === 1 || $(this).find('option:selected').attr('data-safety') === '1';
		const anyTicked = $('.crc-safety-edit input:checked').length > 0 || $.trim($('#crc_safety_notes').val() || '') !== '';
		$('.crc-safety-hint').prop('hidden', !(needs && !anyTicked));
	});

	let crcMediaFrame = null;
	let crcMediaTarget = null;

	function setMedia($wrap, attachment) {
		const id = attachment && attachment.id ? String(attachment.id) : '';
		$wrap.find('input.crc-field[data-field="media_id"]').val(id);
		const url = attachment && attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : (attachment && attachment.url ? attachment.url : '');
		if (url) {
			$wrap.find('.crc-media__preview').empty().append($('<img class="crc-media__img" alt="" />').attr('src', url));
		} else {
			$wrap.find('.crc-media__preview').html('<span class="crc-media__empty">No step image</span>');
		}
		writeHidden();
	}

	$(document).on('click', '.crc-add-material', function () {
		const $wrap = $('#crc-materials');
		$wrap.append(materialTemplate(nextIndex($wrap)));
		syncStepMaterialSelects();
		writeHidden();
	});

	$(document).on('click', '.crc-add-step', function () {
		const $wrap = $('#crc-steps');
		$wrap.append(stepTemplate(nextIndex($wrap)));
		syncStepMaterialSelects();
		writeHidden();
	});

	$(document).on('click', '.crc-media-select', function (e) {
		e.preventDefault();
		crcMediaTarget = $(this).closest('.crc-media');
		if (!window.wp || !wp.media) return;
		if (!crcMediaFrame) {
			crcMediaFrame = wp.media({
				title: adminString('select_image', 'Select image'),
				button: { text: adminString('select_image', 'Select image') },
				multiple: false,
				library: { type: 'image' }
			});
			crcMediaFrame.on('select', function () {
				const selection = crcMediaFrame.state().get('selection');
				const attachment = selection && selection.first ? selection.first().toJSON() : null;
				if (crcMediaTarget) setMedia(crcMediaTarget, attachment);
			});
		}
		crcMediaFrame.open();
	});

	$(document).on('click', '.crc-media-remove', function (e) {
		e.preventDefault();
		const $wrap = $(this).closest('.crc-media');
		$wrap.find('input.crc-field[data-field="media_id"]').val('');
		$wrap.find('.crc-media__preview').html('<span class="crc-media__empty">No step image</span>');
		writeHidden();
	});

	function adminString(key, fallback) {
		return (window.crcAdmin && window.crcAdmin.strings && window.crcAdmin.strings[key]) || fallback;
	}

	function fillMaterialFromLibrary($material, chosen) {
		$material.find('input.crc-field[data-field="library_id"]').val(String(chosen.id));
		if (chosen.brand) $material.find('input.crc-field[data-field="brand"]').val(chosen.brand);
		if (chosen.range) $material.find('input.crc-field[data-field="range"]').val(chosen.range);
		if (chosen.title) $material.find('input.crc-field[data-field="name"]').val(chosen.title);
		if (chosen.code) $material.find('input.crc-field[data-field="code"]').val(chosen.code);
		if (chosen.hex) $material.find('input.crc-field[data-field="hex"]').val(chosen.hex);
		syncStepMaterialSelects();
		writeHidden();
	}

	$(document).on('click', '.crc-link-material', function (e) {
		e.preventDefault();
		const $material = $(this).closest('.crc-material');
		const $existing = $material.find('.crc-link-panel');
		if ($existing.length) { $existing.remove(); return; }

		const $panel = $('<div class="crc-link-panel crc-wide"></div>');
		const $input = $('<input type="search" class="crc-link-search" />').attr('placeholder', adminString('search_materials', 'Search the material library…'));
		const $status = $('<p class="description crc-link-status" aria-live="polite"></p>');
		const $list = $('<ul class="crc-link-results"></ul>');
		$panel.append($input, $status, $list);
		$material.find('.crc-material-linker').after($panel);
		$input.trigger('focus');

		const base = (window.crcAdmin && window.crcAdmin.materialsUrl) ? window.crcAdmin.materialsUrl : '/wp-json/crc/v1/materials';
		const headers = {};
		if (window.crcAdmin && window.crcAdmin.restNonce) { headers['X-WP-Nonce'] = window.crcAdmin.restNonce; }
		let timer = null;
		let requestId = 0;

		function search() {
			const thisRequest = ++requestId;
			const url = base + (base.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent($input.val() || '') + '&per_page=10';
			fetch(url, { credentials: 'same-origin', headers: headers })
				.then(function (res) { if (!res.ok) { throw new Error('Request failed'); } return res.json(); })
				.then(function (results) {
					if (thisRequest !== requestId) return;
					$list.empty();
					if (!Array.isArray(results) || results.length === 0) {
						$status.text(adminString('no_materials', 'No materials found.'));
						return;
					}
					$status.text('');
					results.forEach(function (p) {
						const label = [p.brand || '', p.range || '', p.title || ''].filter(Boolean).join(' ') + ' (ID ' + p.id + ')';
						const $choice = $('<button type="button" class="button-link crc-link-choice"></button>').text(label);
						$choice.on('click', function () { fillMaterialFromLibrary($material, p); $panel.remove(); });
						$list.append($('<li></li>').append($choice));
					});
				})
				.catch(function () {
					if (thisRequest !== requestId) return;
					$list.empty();
					$status.text(adminString('search_failed', 'Material search failed.'));
				});
		}

		$input.on('input', function () { clearTimeout(timer); timer = setTimeout(search, 250); });
		search();
	});

	$(document).on('input', '#crc-material-filter', function () {
		const q = ($(this).val() || '').toLowerCase();
		$('#crc-materials .crc-material').each(function () {
			const text = ($(this).text() + ' ' + $(this).find('input').map(function () { return $(this).val(); }).get().join(' ')).toLowerCase();
			$(this).toggle(text.indexOf(q) !== -1);
		});
	});

	$(document).on('click', '.crc-filter-clear', function () {
		$('#crc-material-filter').val('').trigger('input');
	});

	$(document).on('change', '.crc-step-materials-select', writeHidden);

	$(document).on('focus click', '.crc-shortcode-field', function () { this.select(); });

	$(document).on('click', '.crc-remove', function () {
		const $item = $(this).closest('.crc-item');
		const isMaterial = $item.hasClass('crc-material');
		$item.remove();
		if (isMaterial) syncStepMaterialSelects();
		writeHidden();
	});

	$(document).on('input change', '.crc-field', function () {
		if ($(this).closest('.crc-material').length) {
			syncStepMaterialSelects();
		}
		writeHidden();
	});

	$(function () {
		syncStepMaterialSelects();
		writeHidden();
	});
})(jQuery);
