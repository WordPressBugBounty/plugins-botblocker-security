(function () {
	'use strict';

	var bbcsSetWizVars = window.bbcs_setup_wizard_vars || {};

	var state = {
		currentStep: 0,
		totalSteps: 8,
		selectedPreset: 'strong',
		selectedCaptchaMode: 8,
		selectedInitMode: 'regular',
		selectedCache: 'none'
	};

	var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
	var $$ = function (sel, ctx) { return (ctx || document).querySelectorAll(sel); };

	var presetNames = {
		light: 'Light',
		strong: 'Strong',
		full: 'Full'
	};
	var captchaNames = {
		1: 'Color Buttons',
		2: 'BotBlocker Image Captcha',
		3: 'Google reCAPTCHA v2 with Button',
		4: 'Google reCAPTCHA v2',
		5: 'Dynamic Shape Captcha',
		6: 'Dynamic Digit Captcha',
		7: 'Hold Button Captcha',
		8: 'Silent Auto-Verify (No Captcha)'
	};
	var initNames = {
		regular: 'Regular plugin',
		mu: 'MU-plugin',
		early: 'Early Init'
	};

	function ajax(data) {
		return fetch(bbcsSetWizVars.ajax_url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams(data)
		}).then(function (r) { return r.json(); });
	}

	function saveProgress() {
		localStorage.setItem('bbcs_wizard_progress', JSON.stringify({
			currentStep: state.currentStep,
			selectedPreset: state.selectedPreset,
			selectedCaptchaMode: state.selectedCaptchaMode,
			selectedInitMode: state.selectedInitMode,
			selectedCache: state.selectedCache
		}));
	}

	function restoreProgress() {
		var raw = localStorage.getItem('bbcs_wizard_progress');
		if (!raw) return;
		try {
			var saved = JSON.parse(raw);
			state.currentStep = typeof saved.currentStep === 'number' ? saved.currentStep : 0;
			if (state.currentStep < 0 || state.currentStep >= state.totalSteps) state.currentStep = 0;
			state.selectedPreset = saved.selectedPreset || 'strong';
			state.selectedCaptchaMode = typeof saved.selectedCaptchaMode === 'number' ? saved.selectedCaptchaMode : 8;
			state.selectedInitMode = saved.selectedInitMode || 'regular';
			state.selectedCache = saved.selectedCache || 'none';
		} catch (e) { /* ignore */ }
	}

	function clearProgress() {
		localStorage.removeItem('bbcs_wizard_progress');
		localStorage.removeItem('bbcs_wizard_contact_email');
	}

	function updateMeter() {
		for (var i = 0; i < state.totalSteps; i++) {
			var dot = $('.bbcs-wizdot[data-dot="' + i + '"]');
			var line = $('.bbcs-wizline[data-line="' + i + '"]');
			if (dot) {
				dot.classList.remove('is-active', 'is-done');
				if (i < state.currentStep) dot.classList.add('is-done');
				if (i === state.currentStep) dot.classList.add('is-active');
			}
			if (line) {
				line.classList.toggle('is-done', i < state.currentStep);
			}
		}
	}

	function showStep(step) {
		$$('.bbcs-wizstep').forEach(function (el) { el.classList.remove('is-active'); });
		var stepEl = $('.bbcs-wizstep[data-step="' + step + '"]');
		if (stepEl) stepEl.classList.add('is-active');
		state.currentStep = step;
		updateMeter();
		saveProgress();

		// Step-specific async checks when the step becomes visible
		if (step === 5) {
			checkCacheAvailability();
		}
		if (step === 6) {
			runCompatibilityTests();
		} else {
			compatRun++;
		}
	}

	function applyPreset() {
		var btn = $('#bbcs-wiz-apply-preset');
		if (!btn) return;
		var orig = btn.textContent;
		btn.disabled = true;
		btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-ico--spinner"><use href="#bbcs-i-refresh"></use></svg> Applying...';

		ajax({
			action: 'bbcs_wizard_save_preset',
			nonce: bbcsSetWizVars.nonce,
			preset: state.selectedPreset
		}).then(function (r) {
			btn.disabled = false;
			btn.innerHTML = orig;
			if (r.success) {
				state.selectedPreset = state.selectedPreset;
				state.currentStep = 2;
				saveProgress();
				window.location.reload();
			} else {
				bbcsToast('error', (bbcsSetWizVars.i18n && bbcsSetWizVars.i18n.error_prefix || 'Error: ') + (r.data || 'Unknown error'));
			}
		}).catch(function () {
			btn.disabled = false;
			btn.innerHTML = orig;
		});
	}

	var COMPAT_TIMEOUT = 30000;
	var COMPAT_SOLVE_TIMEOUT = 120000;
	var COMPAT_POLL = 3000;
	var COMPAT_GRACE = 2000;
	var compatRun = 0;
	var compatFixStep = { homepage: 3, login: 3, rest: 2, admin: 2 };
	var compatFailed = [];
	var compatSkipped = [];
	var compatSlow = [];

	function compatText(key, arg) {
		var texts = (bbcsSetWizVars.i18n && bbcsSetWizVars.i18n.compat) || {};
		var text = texts[key] || key;
		if (typeof arg !== 'undefined') text = text.replace('%s', String(arg));
		return text;
	}

	function setTestRow(name, tone, text) {
		var row = $('.bbcs-wiztest[data-test="' + name + '"]');
		if (!row) return;
		var icon = $('.bbcs-wiztest-status .bbcs-ico', row);
		var use = icon ? $('use', icon) : null;
		var label = $('.bbcs-wiztest-text', row);
		if (icon && use) {
			icon.classList.remove('bbcs-ico--spinner', 'bbcs-tx-green', 'bbcs-tx-red', 'bbcs-tx-amber', 'bbcs-dim');
			if (tone === 'ok') {
				use.setAttribute('href', '#bbcs-i-check');
				icon.classList.add('bbcs-tx-green');
			} else if (tone === 'bad') {
				use.setAttribute('href', '#bbcs-i-x');
				icon.classList.add('bbcs-tx-red');
			} else if (tone === 'warn' || tone === 'note') {
				use.setAttribute('href', '#bbcs-i-warning');
				icon.classList.add('bbcs-tx-amber');
			} else if (tone === 'wait') {
				use.setAttribute('href', '#bbcs-i-clock');
				icon.classList.add('bbcs-dim');
			} else {
				use.setAttribute('href', '#bbcs-i-refresh');
				icon.classList.add('bbcs-ico--spinner');
			}
		}
		if (label) {
			if (tone === 'bad') {
				label.textContent = bbcsSetWizVars.i18n.test_failed_prefix + text;
			} else {
				label.textContent = text;
			}
		}
	}

	function probe(url, credentials) {
		var ctrl = null;
		if (typeof AbortController === 'function') ctrl = new AbortController();
		return new Promise(function (resolve) {
			var timer = setTimeout(function () {
				if (ctrl) ctrl.abort();
				resolve({ error: 'timeout' });
			}, COMPAT_TIMEOUT);
			var options = { credentials: credentials || 'same-origin', cache: 'no-store' };
			if (ctrl) options.signal = ctrl.signal;
			fetch(url, options).then(function (r) {
				return r.text().then(function (body) {
					return { status: r.status, url: r.url, body: body };
				});
			}).then(function (res) {
				clearTimeout(timer);
				resolve(res);
			}, function () {
				clearTimeout(timer);
				resolve({ error: 'network' });
			});
		});
	}

	function slowResult(text) {
		return { tone: 'warn', text: text || compatText('timeout'), retry: true };
	}

	function probeFailure(res) {
		if (res.error === 'timeout') return compatText('timeout');
		if (res.error) return compatText('no_response');
		if (res.status < 200 || res.status >= 400) return compatText('http', res.status);
		return '';
	}

	function restData(res) {
		if (res.error) return null;
		try { return JSON.parse(res.body); } catch (e) { return null; }
	}

	function restOtherBlock(res, data) {
		if (res.error || res.status < 400 || !data || !data.code) return null;
		return { tone: 'note', text: compatText('rest_other_block', data.code) };
	}

	function checkRest(res) {
		var data = restData(res);
		if (data && data.code === 'bbcs_challenge_required') return { tone: 'note', text: compatText('rest_challenge'), hint: true, challenged: true };
		if (res.error === 'timeout') return slowResult();
		var other = restOtherBlock(res, data);
		if (other) return other;
		var fail = probeFailure(res);
		if (fail) return { tone: 'bad', text: fail };
		if (!data || !data.namespaces) return { tone: 'bad', text: compatText('rest_no_data') };
		return { tone: 'ok', text: compatText('rest_ok') };
	}

	function runRest(test) {
		return probe(test.url).then(function (res) {
			var result = checkRest(res);
			if (!result.challenged || !test.skip_url) return result;
			return probe(test.skip_url, 'omit').then(function (site) {
				return restOtherBlock(site, restData(site)) || result;
			});
		});
	}

	function checkAdmin(res) {
		if (res.error === 'timeout') return slowResult();
		var fail = probeFailure(res);
		if (fail) return { tone: 'bad', text: fail };
		if (/<body[^>]*class=["'][^"']*\bwp-admin\b/i.test(res.body)) return { tone: 'ok', text: compatText('admin_ok') };
		if (/wp-login\.php/.test(res.url || '')) return { tone: 'bad', text: compatText('admin_login') };
		return { tone: 'bad', text: compatText('admin_blocked') };
	}

	function eventCodes(data) {
		return (data.events || []).map(function (event) { return event.code; });
	}

	function frameView(frame) {
		var doc = null;
		try { doc = frame.contentDocument; } catch (e) { doc = null; }
		if (!doc) return 'unreadable';
		var href = '';
		try { href = frame.contentWindow.location.href; } catch (e) { href = ''; }
		if (!doc.body || href === 'about:blank') return 'loading';
		var tag = doc.querySelector('meta[name="bbcs-selftest-page"]');
		if (!tag) return 'page';
		var kind = tag.getAttribute('content');
		if (kind === 'captcha' || kind === 'block') return kind;
		return 'challenge';
	}

	function pageProblem(name, frame) {
		if (name !== 'login') return '';
		var doc = frame.contentDocument;
		if (doc && (doc.getElementById('loginform') || doc.querySelector('input[type="password"]'))) return '';
		return compatText('login_no_form');
	}

	function frameCheck(run, name, test, statusNonce, onLate) {
		return new Promise(function (resolve) {
			var row = $('.bbcs-wiztest[data-test="' + name + '"]');
			var frame = row ? $('iframe', row) : null;
			var started = Date.now();
			var solveStarted = 0;
			var solveOpened = false;
			var timeoutsSeen = 0;
			var loadedAt = 0;
			var view = 'loading';
			var reported = false;
			var done = false;
			var timer = null;

			function report(result) {
				if (!reported) {
					reported = true;
					resolve(result);
				} else if (onLate && result) {
					onLate(result);
				}
			}

			function finish(result) {
				if (done) return;
				done = true;
				if (timer) clearInterval(timer);
				report(result);
			}

			if (!frame) {
				finish({ tone: 'bad', text: compatText('no_response') });
				return;
			}

			row.bbcsSolveOpened = function () {
				if (done || solveOpened) return;
				solveOpened = true;
				solveStarted = Date.now();
				view = 'loading';
				frame.src = test.url;
			};

			function evaluate(codes, verdict) {
				var challenged = codes.indexOf('challenge_page') !== -1;
				if (view === 'block') {
					finish({ tone: 'bad', text: compatText('page_blocked') });
					return;
				}
				if (view === 'page') {
					var problem = pageProblem(name, frame);
					if (problem) {
						finish({ tone: 'bad', text: problem });
						return;
					}
					if (codes.indexOf('site_served') !== -1 || verdict === 'passed_silently' || verdict === 'captcha_solved') {
						if (solveStarted || verdict === 'captcha_solved') {
							finish({ tone: 'ok', text: compatText('page_solved') });
						} else {
							finish({ tone: 'ok', text: compatText('page_checked') });
						}
						return;
					}
					if (!challenged && Date.now() - loadedAt >= COMPAT_GRACE) {
						finish({ tone: 'ok', text: compatText('page_open') });
						return;
					}
				}
				if (!solveStarted && (view === 'captcha' || verdict === 'captcha_shown')) {
					solveStarted = Date.now();
					report({ tone: 'warn', text: compatText('page_solve'), solve: true });
				}
				if (!solveStarted && (codes.indexOf('captcha_wrong') !== -1 || codes.indexOf('captcha_timeout') !== -1)) {
					finish({ tone: 'bad', text: compatText('verify_failed') });
					return;
				}
				if (solveStarted) {
					var timeouts = codes.filter(function (code) { return code === 'captcha_timeout'; }).length;
					if (Date.now() - solveStarted > COMPAT_SOLVE_TIMEOUT) {
						finish({ tone: 'warn', text: compatText('not_checked') });
					} else if (solveOpened && timeouts > timeoutsSeen) {
						report({ tone: 'warn', text: compatText('captcha_expired'), solve: true });
					}
					timeoutsSeen = timeouts;
					return;
				}
				if (Date.now() - started > COMPAT_TIMEOUT) {
					if (challenged) {
						finish(slowResult(compatText('challenge_stuck')));
					} else {
						finish(slowResult());
					}
				}
			}

			frame.onload = function () {
				if (done) return;
				view = frameView(frame);
				if (view === 'unreadable') {
					finish({ tone: 'warn', text: compatText('page_no_preview') });
					return;
				}
				if (view === 'page') loadedAt = Date.now();
			};
			frame.src = test.url;

			timer = setInterval(function () {
				if (run !== compatRun) {
					finish(null);
					return;
				}
				if (view === 'challenge' || view === 'captcha' || view === 'loading') {
					view = frameView(frame);
					if (view === 'page' && !loadedAt) loadedAt = Date.now();
				}
				ajax({
					action: 'bbcs_selftest_status',
					nonce: statusNonce,
					token: test.token
				}).then(function (r) {
					if (done || run !== compatRun || !r || !r.success || !r.data) return;
					evaluate(eventCodes(r.data), r.data.verdict);
				}).catch(function () {});
			}, COMPAT_POLL);
		});
	}

	function checkPage(run, name, test, statusNonce, onLate) {
		return probe(test.url).then(function (res) {
			if (run !== compatRun) return null;
			return frameCheck(run, name, test, statusNonce, onLate).then(function (frameResult) {
				return [res, frameResult];
			});
		}).then(function (results) {
			if (!results) return null;
			var res = results[0];
			var frameResult = results[1];
			if (!frameResult) return null;
			if (res.error === 'timeout' && frameResult.tone !== 'bad') return slowResult();
			var fail = '';
			if (res.error || !/<meta name="bbcs-selftest-page" content="challenge"/.test(res.body)) fail = probeFailure(res);
			if (fail && frameResult.tone !== 'bad') return { tone: 'bad', text: fail };
			return frameResult;
		});
	}

	function setShowLabel(row) {
		var show = $('.bbcs-wiztest-show', row);
		if (!show) return;
		if (row.classList.contains('is-open')) {
			show.textContent = compatText('hide');
		} else if (row.classList.contains('is-solve')) {
			show.textContent = compatText('solve');
		} else {
			show.textContent = compatText('show');
		}
	}

	function resetCompatibilityRows() {
		$$('.bbcs-wiztest').forEach(function (row) {
			setTestRow(row.getAttribute('data-test'), 'wait', compatText('waiting'));
			row.classList.remove('is-open', 'is-solve');
			row.bbcsSolveOpened = null;
			var hint = $('.bbcs-wiztest-hint', row);
			if (hint) hint.hidden = true;
			var show = $('.bbcs-wiztest-show', row);
			if (show) show.hidden = true;
			setShowLabel(row);
			var frame = $('iframe', row);
			if (frame) {
				frame.onload = null;
				frame.src = 'about:blank';
			}
		});
	}

	function finishCompatibility(run) {
		if (run !== compatRun) return;
		var warnBlock = $('#bbcs-wiz-test-warn');
		var okBlock = $('#bbcs-wiz-test-ok');
		var next = $('#bbcs-wiz-next6');
		var label = $('.bbcs-wiz-next6-label');
		var failed = compatFailed.length > 0;
		var clean = !failed && compatSkipped.length === 0;
		if (warnBlock) warnBlock.hidden = !failed && compatSlow.length === 0;
		if (okBlock) okBlock.hidden = !clean;
		if (next) next.disabled = false;
		if (label) {
			if (clean) {
				label.textContent = compatText('continue');
			} else {
				label.textContent = compatText('continue_anyway');
			}
		}
	}

	function failAllRows(report) {
		['homepage', 'login', 'rest', 'admin'].forEach(function (name) {
			report(name, { tone: 'bad', text: compatText('start_failed') });
		});
	}

	function withoutName(list, name) {
		return list.filter(function (item) { return item !== name; });
	}

	function runCompatibilityTests() {
		compatRun++;
		var run = compatRun;
		var settled = false;
		compatFailed = [];
		compatSkipped = [];
		compatSlow = [];
		resetCompatibilityRows();
		var warnBlock = $('#bbcs-wiz-test-warn');
		var okBlock = $('#bbcs-wiz-test-ok');
		var next = $('#bbcs-wiz-next6');
		if (warnBlock) warnBlock.hidden = true;
		if (okBlock) okBlock.hidden = true;
		if (next) next.disabled = true;

		function report(name, result) {
			if (!result || run !== compatRun) return;
			compatFailed = withoutName(compatFailed, name);
			compatSkipped = withoutName(compatSkipped, name);
			compatSlow = withoutName(compatSlow, name);
			setTestRow(name, result.tone, result.text);
			if (result.tone === 'bad') compatFailed.push(name);
			if (result.tone === 'warn') compatSkipped.push(name);
			if (result.retry) compatSlow.push(name);
			var row = $('.bbcs-wiztest[data-test="' + name + '"]');
			if (!row) return;
			row.classList.toggle('is-solve', !!result.solve);
			var hint = $('.bbcs-wiztest-hint', row);
			if (hint) hint.hidden = !result.hint;
			var show = $('.bbcs-wiztest-show', row);
			if (show) show.hidden = false;
			setShowLabel(row);
		}

		function lateReport(name) {
			return function (result) {
				report(name, result);
				if (settled) finishCompatibility(run);
			};
		}

		ajax({
			action: 'bbcs_wizard_compatibility_test',
			nonce: bbcsSetWizVars.nonce
		}).then(function (r) {
			if (run !== compatRun) return;
			if (!r || !r.success || !r.data || !r.data.tests) {
				failAllRows(report);
				finishCompatibility(run);
				return;
			}
			var tests = r.data.tests;
			var nonce = r.data.status_nonce;
			var jobs = [
				{ row: 'homepage', run: function () { return checkPage(run, 'homepage', tests.homepage, nonce, lateReport('homepage')).then(function (result) { report('homepage', result); }); } },
				{ row: 'login', run: function () { return checkPage(run, 'login', tests.login, nonce, lateReport('login')).then(function (result) { report('login', result); }); } },
				{ row: 'rest', run: function () { return runRest(tests.rest).then(function (result) { report('rest', result); }); } },
				{ row: 'admin', run: function () { return probe(tests.admin.url).then(function (res) { report('admin', checkAdmin(res)); }); } }
			];
			jobs.reduce(function (chain, job) {
				return chain.then(function () {
					if (run !== compatRun) return null;
					setTestRow(job.row, 'info', compatText('checking'));
					return job.run();
				});
			}, Promise.resolve()).then(function () {
				settled = true;
				finishCompatibility(run);
			});
		}).catch(function () {
			if (run !== compatRun) return;
			failAllRows(report);
			finishCompatibility(run);
		});
	}

	function compatFixTarget() {
		var order = ['admin', 'rest', 'login', 'homepage'];
		for (var i = 0; i < order.length; i++) {
			if (compatFailed.indexOf(order[i]) !== -1) return compatFixStep[order[i]];
		}
		return 2;
	}

	function runTestAttack() {
		var btn = $('#bbcs-wiz-run-test');
		if (!btn) return;
		var resultEl = $('#bbcs-wiz-test-result');
		if (!resultEl) return;

		btn.disabled = true;
		btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-ico--spinner"><use href="#bbcs-i-refresh"></use></svg> Testing...';
		resultEl.innerHTML = '';

		ajax({
			action: 'bbcs_wizard_test_attack',
			nonce: bbcsSetWizVars.nonce
		}).then(function (r) {
			btn.disabled = false;
			btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-shield"></use></svg> Run safe test';
			if (r.success) {
				var result = r.data;
				resultEl.innerHTML = '<div class="bbcs-card bbcs-green-card" style="padding:var(--bbcs-sp-3);font-size:var(--bbcs-fs-sm);display:flex;align-items:flex-start;gap:var(--bbcs-sp-2h)"><svg class="bbcs-ico bbcs-ico--sm bbcs-tx-green" style="flex:0 0 auto;margin-top:2px"><use href="#bbcs-i-check"></use></svg> <div><strong>' + (result.message || 'OK') + '</strong><br><span class="bbcs-dim" style="font-size:var(--bbcs-fs-xs)">Reason: ' + (result.event.reason || '-') + ' &middot; URL: ' + (result.event.url || '-') + ' &middot; Action: ' + (result.event.action || '-') + '</span></div></div>';
			} else {
				var msg = (r.data && r.data.message) || 'Test failed';
				resultEl.innerHTML = '<div class="bbcs-card" style="padding:var(--bbcs-sp-3);font-size:var(--bbcs-fs-sm);display:flex;align-items:flex-start;gap:var(--bbcs-sp-2h);background:var(--bbcs-red-dim);border-color:var(--bbcs-red)"><svg class="bbcs-ico bbcs-ico--sm bbcs-tx-red" style="flex:0 0 auto;margin-top:2px"><use href="#bbcs-i-x"></use></svg> <span>' + msg + '</span></div>';
			}
		}).catch(function () {
			btn.disabled = false;
			btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm"><use href="#bbcs-i-shield"></use></svg> Run safe test';
			resultEl.innerHTML = '<div class="bbcs-card" style="padding:var(--bbcs-sp-3);font-size:var(--bbcs-fs-sm);display:flex;align-items:flex-start;gap:var(--bbcs-sp-2h);background:var(--bbcs-red-dim);border-color:var(--bbcs-red)"><svg class="bbcs-ico bbcs-ico--sm bbcs-tx-red" style="flex:0 0 auto;margin-top:2px"><use href="#bbcs-i-x"></use></svg> <span>AJAX error</span></div>';
		});
	}

	function saveExclusions() {
		var adminsEl = $('.bbcs-wizcheck[data-key="exclude-admins"]');
		var currentIpEl = $('.bbcs-wizcheck[data-key="exclude-current-ip"]');
		var cronEl = $('.bbcs-wizcheck[data-key="exclude-cron"]');

		ajax({
			action: 'bbcs_wizard_save_exclusions',
			nonce: bbcsSetWizVars.nonce,
			exclude_admins: adminsEl && adminsEl.classList.contains('is-on') ? 1 : 0,
			exclude_current_ip: currentIpEl && currentIpEl.classList.contains('is-on') ? 1 : 0,
			exclude_cron: cronEl && cronEl.classList.contains('is-on') ? 1 : 0,
			current_ip: bbcsSetWizVars.current_ip || ''
		});
	}

	function fieldValue(sel) {
		var el = $(sel);
		return el ? el.value.trim() : '';
	}

	function toggleOn(name) {
		var el = $('.bbcs-toggle[data-recaptcha-toggle="' + name + '"]');
		return el && el.classList.contains('is-on') ? 1 : 0;
	}

	function saveCaptchaAndAdvance() {
		var btn = $('#bbcs-wiz-next3');
		if (!btn) return;
		var orig = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-ico--spinner"><use href="#bbcs-i-refresh"></use></svg> ' + (bbcsSetWizVars.i18n.saving || 'Saving...');

		ajax({
			action: 'bbcs_wizard_save_captcha',
			nonce: bbcsSetWizVars.nonce,
			captcha_mode: state.selectedCaptchaMode,
			recaptcha_key2: fieldValue('#bbcs-wiz-recaptcha-key2'),
			recaptcha_secret2: fieldValue('#bbcs-wiz-recaptcha-secret2'),
			recaptcha_key3: fieldValue('#bbcs-wiz-recaptcha-key3'),
			recaptcha_secret3: fieldValue('#bbcs-wiz-recaptcha-secret3'),
			recaptcha_tresshold: fieldValue('#bbcs-wiz-recaptcha-threshold') || '0.5',
			recaptcha_check: toggleOn('enable'),
			recaptcha_v3_ipv6_block: toggleOn('ipv6')
		}).then(function (r) {
			btn.disabled = false;
			btn.innerHTML = orig;
			if (r.success) {
				showStep(4);
			} else {
				bbcsToast('error', (bbcsSetWizVars.i18n && bbcsSetWizVars.i18n.error_prefix || 'Error: ') + (r.data || 'Unknown error'));
			}
		}).catch(function () { btn.disabled = false; btn.innerHTML = orig; });
	}

	function saveInitAndAdvance() {
		var btn = $('#bbcs-wiz-next4');
		if (!btn) return;
		var orig = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-ico--spinner"><use href="#bbcs-i-refresh"></use></svg> ' + (bbcsSetWizVars.i18n.saving || 'Saving...');

		ajax({
			action: 'bbcs_wizard_save_init_mode',
			nonce: bbcsSetWizVars.nonce,
			init_mode: state.selectedInitMode
		}).then(function (r) {
			btn.disabled = false;
			btn.innerHTML = orig;
			if (r.success) {
				showStep(5);
			} else {
				bbcsToast('error', (bbcsSetWizVars.i18n && bbcsSetWizVars.i18n.error_prefix || 'Error: ') + (r.data || 'Unknown error'));
			}
		}).catch(function () { btn.disabled = false; btn.innerHTML = orig; });
	}

	function checkCacheAvailability() {
		var redisCard = $('.bbcs-wizcard[data-cache="redis"]');
		var memcachedCard = $('.bbcs-wizcard[data-cache="memcached"]');
		// Lock both while checking
		[redisCard, memcachedCard].forEach(function (card) {
			if (card) { card.style.opacity = '0.5'; card.style.pointerEvents = 'none'; }
		});
		ajax({
			action: 'bbcs_wizard_check_cache',
			nonce: bbcsSetWizVars.nonce
		}).then(function (r) {
			if (!r.success) {
				// On error, unlock both and show red X
				[redisCard, memcachedCard].forEach(function (card) {
					if (!card) return;
					card.style.opacity = '0.5';
					card.style.pointerEvents = 'none';
					var status = card.querySelector('.bbcs-cache-status');
					if (status) status.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-tx-red"><use href="#bbcs-i-x"></use></svg>';
				});
				return;
			}
			['redis', 'memcached'].forEach(function (type) {
				var card = $('.bbcs-wizcard[data-cache="' + type + '"]');
				if (!card) return;
				var status = card.querySelector('.bbcs-cache-status');
				if (!status) return;
				if (r.data[type]) {
					status.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-tx-green"><use href="#bbcs-i-check"></use></svg>';
					card.style.opacity = '';
					card.style.pointerEvents = '';
				} else {
					status.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-tx-red"><use href="#bbcs-i-x"></use></svg>';
				}
			});
		});
	}

	function saveCacheAndAdvance() {
		var btn = $('#bbcs-wiz-next5');
		if (!btn) return;
		var orig = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-ico--spinner"><use href="#bbcs-i-refresh"></use></svg> ' + (bbcsSetWizVars.i18n.saving || 'Saving...');

		ajax({
			action: 'bbcs_wizard_save_cache',
			nonce: bbcsSetWizVars.nonce,
			cache_type: state.selectedCache
		}).then(function (r) {
			btn.disabled = false;
			btn.innerHTML = orig;
			if (r.success) {
				showStep(6);
			} else {
				bbcsToast('error', (bbcsSetWizVars.i18n && bbcsSetWizVars.i18n.error_prefix || 'Error: ') + (r.data || 'Unknown error'));
			}
		}).catch(function () { btn.disabled = false; btn.innerHTML = orig; });
	}

	function completeWizard() {
		var email = $('#bbcs-wiz-contact-email');
		var contactEmail = email ? email.value.trim() : '';

		ajax({
			action: 'bbcs_wizard_complete',
			nonce: bbcsSetWizVars.nonce,
			contact_email: contactEmail
		}).then(function (r) {
			if (r.success) {
				clearProgress();
				var presetEl = $('#bbcs-wiz-final-preset');
				if (presetEl) presetEl.textContent = presetNames[state.selectedPreset] || 'Strong';
				var captchaEl = $('#bbcs-wiz-final-captcha');
				if (captchaEl) captchaEl.textContent = captchaNames[state.selectedCaptchaMode] || 'Silent Auto-Verify (No Captcha)';
				var initEl = $('#bbcs-wiz-final-init');
				if (initEl) initEl.textContent = initNames[state.selectedInitMode] || 'Regular plugin';
				var scoreEl = $('#bbcs-wiz-final-score');
				if (scoreEl && r.data && r.data.score) scoreEl.textContent = r.data.score + '%';
			}
		});
	}

	function goToStep(step) {
		// Run side effects for current step before advancing
		if (step > state.currentStep) {
			if (state.currentStep === 0 && step >= 1) {
				showStep(step);
				return;
			}
			if (state.currentStep === 1 && step >= 2) {
				applyPreset();
				return;
			}
			if (state.currentStep === 2 && step >= 3) {
				saveExclusions();
				showStep(step);
				return;
			}
			if (state.currentStep === 3 && step >= 4) {
				saveCaptchaAndAdvance();
				return;
			}
			if (state.currentStep === 4 && step >= 5) {
				saveInitAndAdvance();
				return;
			}
			if (state.currentStep === 5 && step >= 6) {
				saveCacheAndAdvance();
				return;
			}
			if (state.currentStep === 6 && step >= 7) {
				completeWizard();
				showStep(step);
				return;
			}
		}
		showStep(step);
	}

	function goBack(step) {
		showStep(step);
	}

	function skipToDefaults() {
		var btn = $('#bbcs-wiz-skip');
		if (btn) { btn.disabled = true; btn.innerHTML = '<svg class="bbcs-ico bbcs-ico--sm bbcs-ico--spinner"><use href="#bbcs-i-refresh"></use></svg> ' + (bbcsSetWizVars.i18n.saving || 'Saving...'); }
		state.selectedPreset = 'strong';
		saveProgress();
		ajax({
			action: 'bbcs_wizard_save_preset',
			nonce: bbcsSetWizVars.nonce,
			preset: 'strong'
		}).then(function () {
			window.location.href = bbcsSetWizVars.dashboard_url;
		}).catch(function () {
			window.location.href = bbcsSetWizVars.dashboard_url;
		});
	}

	function initEmail() {
		var input = $('#bbcs-wiz-contact-email');
		if (!input) return;
		var stored = localStorage.getItem('bbcs_wizard_contact_email');
		if (stored) {
			input.value = stored;
		} else if (!input.value && bbcsSetWizVars.current_user_email) {
			input.value = bbcsSetWizVars.current_user_email;
		}
		input.addEventListener('input', function () {
			localStorage.setItem('bbcs_wizard_contact_email', input.value.trim());
		});
	}

	function updateCaptchaSelection(mode) {
		var modeValue = String(mode);
		$$('.bbcs-wizcaptcha-option, .bbcs-wizcard[data-captcha]').forEach(function (option) {
			option.classList.toggle('is-sel', option.getAttribute('data-captcha') === modeValue);
		});
		$$('.bbcs-wizcaptcha-radio').forEach(function (radio) {
			radio.checked = radio.value === modeValue;
		});
		var v2Fields = $('[data-recaptcha-fields="v2"]');
		if (v2Fields) {
			v2Fields.hidden = modeValue !== '3' && modeValue !== '4';
			var v2Media = $('[data-captcha-detail="' + modeValue + '"] .bbcs-wizcaptcha-media');
			if (!v2Fields.hidden && v2Media && v2Fields.parentNode !== v2Media) v2Media.appendChild(v2Fields);
		}
		$$('[data-captcha-detail]').forEach(function (detail) {
			var active = detail.getAttribute('data-captcha-detail') === modeValue;
			detail.hidden = !active;
			detail.classList.toggle('is-active', active);
			var video = $('video', detail);
			if (!video) return;
			if (active && typeof video.play === 'function') {
				try {
					var playPromise = video.play();
					if (playPromise && typeof playPromise.catch === 'function') playPromise.catch(function () {});
				} catch (e) {}
			} else if (typeof video.pause === 'function') {
				video.pause();
			}
		});
	}

	function bindEvents() {
		$('#bbcs-wiz-start') && $('#bbcs-wiz-start').addEventListener('click', function () { goToStep(1); });
		$('#bbcs-wiz-skip') && $('#bbcs-wiz-skip').addEventListener('click', function () {
			bbcsConfirm(bbcsSetWizVars.i18n && bbcsSetWizVars.i18n.confirm_apply_defaults || 'Are you sure?', skipToDefaults);
		});

		$$('.bbcs-wizcard[data-preset]').forEach(function (card) {
			card.addEventListener('click', function (e) {
				if (e.target.closest('.bbcs-wizcard-pro-overlay') || e.target.closest('.bbcs-wizcard-pro-link')) return;
				if (card.querySelector('.bbcs-wizcard-pro-overlay')) return;
				$$('.bbcs-wizcard[data-preset]').forEach(function (c) { c.classList.remove('is-sel'); });
				card.classList.add('is-sel');
				state.selectedPreset = card.getAttribute('data-preset');
				saveProgress();
				var btn = $('#bbcs-wiz-apply-preset');
				if (btn) btn.disabled = false;
			});
		});

		$('#bbcs-wiz-apply-preset') && $('#bbcs-wiz-apply-preset').addEventListener('click', applyPreset);

		$$('.bbcs-wizcaptcha-radio').forEach(function (radio) {
			radio.addEventListener('change', function () {
				state.selectedCaptchaMode = parseInt(radio.value, 10);
				updateCaptchaSelection(state.selectedCaptchaMode);
				saveProgress();
			});
		});

		$$('.bbcs-wizcard[data-captcha]').forEach(function (card) {
			card.addEventListener('click', function () {
				state.selectedCaptchaMode = parseInt(card.getAttribute('data-captcha'), 10);
				updateCaptchaSelection(state.selectedCaptchaMode);
				saveProgress();
			});
		});

		$$('[data-recaptcha-toggle]').forEach(function (toggle) {
			toggle.addEventListener('click', function () {
				var on = !toggle.classList.contains('is-on');
				toggle.classList.toggle('is-on', on);
				toggle.setAttribute('aria-checked', on ? 'true' : 'false');
				if (toggle.getAttribute('data-recaptcha-toggle') === 'enable') {
					var v3Fields = $('[data-recaptcha-fields="v3"]');
					if (v3Fields) v3Fields.hidden = !on;
				}
			});
		});

		var recaptchaThreshold = $('#bbcs-wiz-recaptcha-threshold');
		if (recaptchaThreshold) {
			recaptchaThreshold.addEventListener('input', function () {
				var value = $('#bbcs-wiz-recaptcha-threshold-value');
				if (value) value.textContent = recaptchaThreshold.value;
			});
		}

		$$('.bbcs-wizcard[data-init]').forEach(function (card) {
			card.addEventListener('click', function (e) {
				if (e.target.closest('.bbcs-wizcard-pro-overlay') || e.target.closest('.bbcs-wizcard-pro-link')) return;
				if (card.querySelector('.bbcs-wizcard-pro-overlay')) return;
				$$('.bbcs-wizcard[data-init]').forEach(function (c) { c.classList.remove('is-sel'); });
				card.classList.add('is-sel');
				state.selectedInitMode = card.getAttribute('data-init');
				saveProgress();
			});
		});

		$$('.bbcs-wizcard[data-cache]').forEach(function (card) {
			card.addEventListener('click', function () {
				if (card.style.opacity === '0.5') return;
				$$('.bbcs-wizcard[data-cache]').forEach(function (c) { c.classList.remove('is-sel'); });
				card.classList.add('is-sel');
				state.selectedCache = card.getAttribute('data-cache');
				saveProgress();
			});
		});

		$$('.bbcs-wizcheck').forEach(function (check) {
			check.addEventListener('click', function () {
				check.classList.toggle('is-on');
			});
		});

		// Back buttons for steps 1-6
		for (var i = 1; i <= 6; i++) {
			(function (step) {
				var btn = $('#bbcs-wiz-back' + step);
				if (btn) btn.addEventListener('click', function () { goBack(step - 1); });
			})(i);
		}

		for (var j = 2; j <= 6; j++) {
			(function (step) {
				var btn = $('#bbcs-wiz-next' + step);
				if (btn) btn.addEventListener('click', function () { goToStep(step + 1); });
			})(j);
		}

		$('#bbcs-wiz-fix-manual') && $('#bbcs-wiz-fix-manual').addEventListener('click', function () { goToStep(compatFixTarget()); });
		$('#bbcs-wiz-test-retry') && $('#bbcs-wiz-test-retry').addEventListener('click', runCompatibilityTests);

		$$('.bbcs-wiztest-show').forEach(function (show) {
			show.addEventListener('click', function () {
				var row = show.closest('.bbcs-wiztest');
				if (!row) return;
				var open = row.classList.toggle('is-open');
				if (open && row.classList.contains('is-solve') && row.bbcsSolveOpened) row.bbcsSolveOpened();
				setShowLabel(row);
			});
		});

		// TODO: Add test attack button UI (#bbcs-wiz-run-test) - reserved for future step
		//$('#bbcs-wiz-run-test') && $('#bbcs-wiz-run-test').addEventListener('click', runTestAttack);
	}

	function restoreUIState() {
		var presetCard = $('.bbcs-wizcard[data-preset="' + state.selectedPreset + '"]');
		if (presetCard) {
			$$('.bbcs-wizcard[data-preset]').forEach(function (c) { c.classList.remove('is-sel'); });
			presetCard.classList.add('is-sel');
		}

		var captchaCard = $('.bbcs-wizcard[data-captcha="' + state.selectedCaptchaMode + '"]');
		updateCaptchaSelection(state.selectedCaptchaMode);
		if (captchaCard) captchaCard.classList.add('is-sel');

		var initCard = $('.bbcs-wizcard[data-init="' + state.selectedInitMode + '"]');
		if (initCard) {
			$$('.bbcs-wizcard[data-init]').forEach(function (c) { c.classList.remove('is-sel'); });
			initCard.classList.add('is-sel');
		}

		var cacheCard = $('.bbcs-wizcard[data-cache="' + state.selectedCache + '"]');
		if (cacheCard) {
			$$('.bbcs-wizcard[data-cache]').forEach(function (c) { c.classList.remove('is-sel'); });
			cacheCard.classList.add('is-sel');
		}
	}

	function init() {
		restoreProgress();
		// Populate captcha names from the rendered option list so that the
		// finish summary shows the correct label for addon modes (90+).
		$$('.bbcs-wizcaptcha-option').forEach(function (option) {
			var id = parseInt(option.getAttribute('data-captcha'), 10);
			var titleEl = option.querySelector('.bbcs-wizcaptcha-option-title');
			if (id && titleEl) captchaNames[id] = titleEl.textContent.trim();
		});
		restoreUIState();
		bindEvents();
		initEmail();

		// Display current IP
		if (bbcsSetWizVars.current_ip) {
			var ipEl = $('#bbcs-wiz-myip');
			if (ipEl) ipEl.textContent = bbcsSetWizVars.current_ip;
		}

		showStep(state.currentStep);

		if (state.currentStep === 7) {
			completeWizard();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
