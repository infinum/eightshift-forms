const { test, expect } = require('@playwright/test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');

const loader = readFileSync(resolve(__dirname, '../../src/Blocks/components/form/assets/recaptcha-loader.js'), 'utf8');

test('retries the bootstrap when its secondary script never becomes ready', async ({ page }) => {
	let requests = 0;
	await page.route('https://captcha.test/**', async (route) => {
		const path = new URL(route.request().url()).pathname;

		if (path === '/') {
			await route.fulfill({ contentType: 'text/html', body: '<html></html>' });
		} else if (path === '/loader.js') {
			await route.fulfill({ contentType: 'text/javascript', body: loader });
		} else {
			requests++;
			const body = requests === 1 ? 'window.grecaptcha = { ready() {} };' : 'window.grecaptcha = { ready(cb) { cb(); }, execute() { return "token"; } };';
			await route.fulfill({ contentType: 'text/javascript', body });
		}
	});
	await page.clock.install();
	await page.goto('https://captcha.test/');
	await page.evaluate(async () => {
		const { executeRecaptcha } = await import('/loader.js');
		const state = { getStateCaptchaIsEnterprise: () => false, getStateCaptchaScriptUrl: () => '/bootstrap.js' };
		window.loadCaptcha = () => executeRecaptcha(state, 'test-key', 'submit');
		window.firstAttempt = window.loadCaptcha().catch((error) => error.message);
	});
	await expect.poll(() => page.evaluate(() => Boolean(window.grecaptcha))).toBe(true);
	await page.clock.fastForward(15001);
	await expect(page.evaluate(() => window.firstAttempt)).resolves.toContain('timed out');
	await expect(page.evaluate(() => window.loadCaptcha())).resolves.toBe('token');
	expect(requests).toBe(2);
});

test('rapid submits while reCAPTCHA is loading only submit once', async ({ page }) => {
	const formSource = readFileSync(resolve(__dirname, '../../src/Blocks/components/form/assets/form.js'), 'utf8');
	const modules = {
		'/form.js': formSource.replace(/^import .* from '@eightshift\/.*';$/gm, ''),
		'/recaptcha-loader': loader,
		'/state-init': 'export const StateEnum = {}, prefix = "esForms", setStateFormInitial = null, setStateWindow = () => { window.esForms = {}; }, removeStateForm = null;',
	};
	await page.route('https://captcha.test/**', (route) => {
		const path = new URL(route.request().url()).pathname;

		return path === '/' ? route.fulfill({ contentType: 'text/html', body: '<form><button>Submit</button></form>' }) : route.fulfill({ contentType: 'text/javascript', body: modules[path] });
	});
	await page.goto('https://captcha.test/');
	const result = await page.evaluate(async () => {
		const { Form } = await import('/form.js');
		const tokens = [];
		const form = new Form({
			getState: () => ({
				getStateCaptchaIsUsed: () => true,
				getStateCaptchaType: () => 'google',
				getStateCaptchaIsEnterprise: () => false,
				getStateCaptchaScriptUrl: () => '',
				getStateCaptchaSubmitAction: () => 'submit',
				getStateCaptchaSiteKey: () => 'test-key',
			}),
			getEnrichment() {},
			getConditionalTags() {},
			getSteps() {},
			getGeolocation() {},
		});
		let token;
		form.setFormDataCaptcha = (data) => (token = data.token);
		form.formSubmit = async () => tokens.push(token);
		const element = document.querySelector('form');
		const submissions = [];
		element.addEventListener('submit', (event) => {
			event.preventDefault();
			submissions.push(form.runFormCaptcha('1'));
		});
		element.requestSubmit();
		element.requestSubmit();
		window.grecaptcha = { execute: async () => 'token' };
		await Promise.all(submissions);
		const afterRapidSubmit = [...tokens];
		element.requestSubmit();
		await submissions.at(-1);

		return { afterRapidSubmit, afterNextSubmit: tokens };
	});
	expect(result).toEqual({ afterRapidSubmit: ['token'], afterNextSubmit: ['token', 'token'] });
});

for (const isEnterprise of [false, true]) {
	test(`waits for the configured ${isEnterprise ? 'Enterprise' : 'v3'} key when another bootstrap is already ready`, async ({ page }) => {
		let requests = 0;
		await page.route('https://captcha.test/**', (route) => {
			const path = new URL(route.request().url()).pathname;

			if (path === '/') {
				return route.fulfill({ contentType: 'text/html', body: '<html></html>' });
			}

			if (path === '/loader.js') {
				return route.fulfill({ contentType: 'text/javascript', body: loader });
			}

			requests++;

			return route.fulfill({
				contentType: 'text/javascript',
				body: `
				const api = ${isEnterprise ? 'window.grecaptcha.enterprise' : 'window.grecaptcha'};
				api.register = () => { api.execute = (key, { action }) => key + ':' + action; };
			`,
			});
		});
		await page.goto('https://captcha.test/');
		const result = await page.evaluate(async (enterprise) => {
			const { executeRecaptcha } = await import('/loader.js');
			let attempts = 0;
			const api = {
				ready: (callback) => callback(),
				execute() {
					attempts++;
					// Simulate key registration after the already-ready API first rejects our key.
					api.register?.();

					throw new Error('Invalid site key or not loaded in api.js: our-key');
				},
			};
			window.grecaptcha = enterprise ? { enterprise: api } : api;
			const state = { getStateCaptchaIsEnterprise: () => enterprise, getStateCaptchaScriptUrl: () => '/bootstrap.js?render=our-key' };
			const token = await executeRecaptcha(state, 'our-key', 'submit');

			return { attempts, token };
		}, isEnterprise);
		expect(result).toEqual({ attempts: 1, token: 'our-key:submit' });
		expect(requests).toBe(1);
	});
}

test('does not inject reCAPTCHA when a consent tool blocks the WordPress tag', async ({ page }) => {
	let requests = 0;
	await page.route('https://captcha.test/**', (route) => {
		const path = new URL(route.request().url()).pathname;

		if (path === '/') {
			return route.fulfill({ contentType: 'text/html', body: '<form></form><script type="text/plain" src="/bootstrap.js"></script>' });
		}

		if (path === '/loader.js') {
			return route.fulfill({ contentType: 'text/javascript', body: loader });
		}

		requests++;

		return route.abort();
	});
	await page.clock.install();
	await page.goto('https://captcha.test/');
	await page.evaluate(async () => {
		const { executeRecaptcha, preloadRecaptcha } = await import('/loader.js');
		const state = { getStateCaptchaIsEnterprise: () => false, getStateCaptchaScriptUrl: () => '' };
		preloadRecaptcha(state, document.querySelector('form'));
		window.submit = executeRecaptcha(state, 'our-key', 'submit').catch((error) => error.message);
	});
	await page.clock.fastForward(5001);
	await expect(page.evaluate(() => window.submit)).resolves.toBe('reCAPTCHA API unavailable');
	expect(requests).toBe(0);
	await expect(page.locator('script[src="/bootstrap.js"]')).toHaveCount(1);
});
