let pending;

const loadTimeout = 15000;
const getApi = (isEnterprise) => (isEnterprise ? window.grecaptcha?.enterprise : window.grecaptcha);

function loadRecaptcha(state) {
	if (pending) {
		return pending;
	}

	const isEnterprise = state.getStateCaptchaIsEnterprise();
	let script;
	let timeout;

	pending = new Promise((resolve, reject) => {
		const ready = () => {
			const api = getApi(isEnterprise);

			if (!api?.ready) {
				reject(new Error('reCAPTCHA API unavailable'));

				return;
			}
			api.ready(() => resolve());
		};

		timeout = setTimeout(() => reject(new Error('reCAPTCHA load timed out')), loadTimeout);

		script = document.createElement('script');
		script.src = state.getStateCaptchaScriptUrl();
		script.async = true;
		script.addEventListener('load', ready, { once: true });
		script.addEventListener('error', () => reject(new Error('reCAPTCHA failed to load')), { once: true });
		document.head.append(script);
	})
		.catch((error) => {
			script?.remove();
			pending = undefined;

			throw error;
		})
		.finally(() => clearTimeout(timeout));

	return pending;
}

function waitForReady(api) {
	let timeout;

	return new Promise((resolve, reject) => {
		timeout = setTimeout(() => reject(new Error('reCAPTCHA load timed out')), loadTimeout);
		api.ready(() => resolve());
	}).finally(() => clearTimeout(timeout));
}

export async function executeRecaptcha(state, siteKey, action) {
	const scriptUrl = state.getStateCaptchaScriptUrl();

	if (scriptUrl) {
		await loadRecaptcha(state);
	}

	const isEnterprise = state.getStateCaptchaIsEnterprise();
	let waitForWordPressScript = !scriptUrl;
	let deadline = performance.now() + 5000;
	let error = new Error('reCAPTCHA API unavailable');

	do {
		let api = getApi(isEnterprise);

		if (waitForWordPressScript && api?.ready) {
			await waitForReady(api);
			waitForWordPressScript = false;
			deadline = performance.now() + 5000;
			api = getApi(isEnterprise);
		}

		if (api?.execute) {
			try {
				return await api.execute(siteKey, { action });
			} catch (executeError) {
				// With another bootstrap on the page, the API can be ready before our key is registered.
				if (!executeError?.message?.includes('not loaded in api.js')) {
					throw executeError;
				}
				error = executeError;
			}
		}

		await new Promise((resolve) => setTimeout(resolve, 50));
	} while (performance.now() < deadline);

	throw error;
}

const observedForms = new WeakSet();

export function preloadRecaptcha(state, form) {
	if (!form || !state.getStateCaptchaScriptUrl() || observedForms.has(form)) {
		return;
	}
	observedForms.add(form);

	const preload = () => {
		controller.abort();
		observer?.disconnect();
		// If preloading fails, submission can retry and report the error.
		loadRecaptcha(state).catch(() => {});
	};
	const controller = new AbortController();
	let observer;

	for (const event of ['focusin', 'pointerdown', 'keydown']) {
		form.addEventListener(event, preload, { signal: controller.signal });
	}

	if ('IntersectionObserver' in window) {
		observer = new IntersectionObserver(
			(entries) => {
				if (entries.some(({ isIntersecting }) => isIntersecting)) {
					preload();
				}
			},
			{ rootMargin: '200px' },
		);
		observer.observe(form);
	}
}
