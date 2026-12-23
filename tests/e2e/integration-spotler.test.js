const { test, expect } = require('@playwright/test');
const { openUrl, submitFormAction, populateInput, populateCheckbox, getField, getFieldError } = require('./helpers');

const URL = 'integration-spotler';
const SUBMIT_URL = '/eightshift-forms/v1/submit/spotler';
const MOCK_URL = '/wp-json/es-e2e/v1/spotler-mock';
const ITEMS_URL = '/wp-json/eightshift-forms/v1/integration-items/spotler';

// The Mail+ mock keeps its log in one WordPress option, so these tests must not run in parallel.
test.describe.configure({ mode: 'serial' });

const resetMock = async (request, mode = 'default') => {
	// Playground answers the first request of a new client with an auto-login redirect, which would turn a POST into a GET.
	await request.get(MOCK_URL);

	const response = await request.post(`${MOCK_URL}/reset`, { data: { mode } });
	expect(response.ok()).toBe(true);
};

const getMockLog = async (request) => {
	const response = await request.get(MOCK_URL);
	expect(response.ok()).toBe(true);

	return await response.json();
};

const getSubscribeCalls = (log) => log.filter((entry) => entry.path.endsWith('/subscription/subscribe'));

/**
 * Split a multipart/form-data body into its named parts.
 *
 * @param {string} body - Request body.
 * @param {string} boundary - Multipart boundary from the content type.
 */
const parseMultipart = (body, boundary) => {
	return body
		.split(`--${boundary}`)
		.map((part) => part.match(/name="([^"]+)"\r\n\r\n([\s\S]*)\r\n$/))
		.filter(Boolean)
		.map(([, name, value]) => ({ name, value: JSON.parse(value) }));
};

/**
 * Build a multipart/form-data body from named parts.
 *
 * @param {Array<{name: string, value: Object}>} parts - Parts to send.
 * @param {string} boundary - Multipart boundary from the content type.
 */
const buildMultipart = (parts, boundary) => {
	const body = parts.map(({ name, value }) => `--${boundary}\r\nContent-Disposition: form-data; name="${name}"\r\n\r\n${JSON.stringify(value)}\r\n`);

	return `${body.join('')}--${boundary}--\r\n`;
};

/**
 * Submit the hidden `age` field with a value typed as is, bypassing the browser number input.
 *
 * @param {import('@playwright/test').Page} page - The page instance.
 * @param {string} age - Value to submit.
 */
const routeAgeValue = async (page, age) => {
	await page.route(`**${SUBMIT_URL}`, async (route) => {
		const submitRequest = route.request();
		const boundary = submitRequest.headers()['content-type'].split('boundary=')[1];
		const parts = parseMultipart(submitRequest.postData(), boundary).filter(({ name }) => name !== 'age');
		const template = parts.find(({ name }) => name === 'firstName').value;

		parts.push({ name: 'age', value: { ...template, name: 'age', value: age, typeCustom: 'number' } });

		await route.continue({ postData: buildMultipart(parts, boundary) });
	});
};

const fillValidSubscription = async (page, email = 'jane@example.com') => {
	await populateInput(page, 'email', email);
	await populateInput(page, 'firstName', 'Jane');
	await populateCheckbox(page, 'interests', '1');
};

test.describe('Spotler Mail+ integration tests', () => {
	test.beforeEach(async ({ request }) => {
		await resetMock(request);
	});

	test('renders the synced fields without the permission property', async ({ page }) => {
		await openUrl(page, URL);

		await expect(await getField(page, 'email')).toBeVisible();
		await expect(page.locator('.es-field[data-field-name="email"] .es-input')).toHaveAttribute('type', 'email');
		await expect(await getField(page, 'firstName')).toBeVisible();
		await expect(await getField(page, 'interests')).toBeVisible();
		await expect(await getField(page, 'age')).toBeHidden();
		await expect(await getField(page, 'otherLists')).toBeHidden();
		await expect(await getField(page, 'permissions')).toHaveCount(0);
	});

	test('offers only the entries of the permissions property as items', async ({ page }) => {
		// The items route is for logged-in editors: the page visit logs the browser in, then core hands out a REST nonce.
		await openUrl(page, URL);

		const nonce = await (await page.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text();
		const response = await page.request.get(ITEMS_URL, { headers: { 'X-WP-Nonce': nonce } });

		expect(response.ok()).toBe(true);
		expect((await response.json()).data.integrationItems).toEqual([
			{ label: 'Audience HR', value: 'permissions---1' },
			{ label: 'Audience SI', value: 'permissions---2' },
		]);
	});

	test('subscribes with the form permission and a valid OAuth signature', async ({ page, request }) => {
		await openUrl(page, URL);
		await fillValidSubscription(page);

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('success');

		const log = await getMockLog(request);
		const subscribeCalls = getSubscribeCalls(log);

		expect(log.every((entry) => entry.signatureValid)).toBe(true);
		expect(subscribeCalls).toHaveLength(1);
		expect(subscribeCalls[0].body).toEqual({
			properties: {
				email: 'jane@example.com',
				firstName: 'Jane',
				interests: [{ bit: 1, enabled: true }],
				permissions: [{ bit: 1, enabled: true }],
			},
		});
	});

	test('ignores forged permissions, unknown bits, hidden sets and unknown properties', async ({ page, request }) => {
		await openUrl(page, URL);
		await fillValidSubscription(page);

		await page.route(`**${SUBMIT_URL}`, async (route) => {
			const submitRequest = route.request();
			const boundary = submitRequest.headers()['content-type'].split('boundary=')[1];
			const parts = parseMultipart(submitRequest.postData(), boundary);
			const checkbox = parts.find(({ name }) => name === 'interests[0]').value;

			const forged = parts.map((part) => {
				if (part.name === 'interests[1]') {
					return { ...part, value: { ...part.value, value: '99', innerName: '99' } };
				}

				if (part.name === 'otherLists[0]') {
					return { ...part, value: { ...part.value, value: '1' } };
				}

				return part;
			});

			forged.push({ name: 'permissions[0]', value: { ...checkbox, name: 'permissions', value: '2', innerName: '2' } });
			forged.push({ name: 'isAdmin', value: { name: 'isAdmin', value: 'yes', type: 'input', typeCustom: 'text', custom: '', innerName: '' } });

			await route.continue({ postData: buildMultipart(forged, boundary) });
		});

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('success');

		const subscribeCalls = getSubscribeCalls(await getMockLog(request));

		expect(subscribeCalls).toHaveLength(1);
		expect(subscribeCalls[0].body).toEqual({
			properties: {
				email: 'jane@example.com',
				firstName: 'Jane',
				interests: [{ bit: 1, enabled: true }],
				permissions: [{ bit: 1, enabled: true }],
			},
		});
	});

	test('rejects set bits that are not exact integers', async ({ page, request }) => {
		await openUrl(page, URL);
		await fillValidSubscription(page);

		await page.route(`**${SUBMIT_URL}`, async (route) => {
			const submitRequest = route.request();
			const boundary = submitRequest.headers()['content-type'].split('boundary=')[1];
			const parts = parseMultipart(submitRequest.postData(), boundary);

			const forged = parts.map((part) =>
				part.name === 'interests[0]' ? { ...part, value: { ...part.value, value: '1e0', innerName: '1e0' } } : part
			);

			forged.push({ name: 'interests[9]', value: { ...parts.find(({ name }) => name === 'interests[0]').value, value: '1.5', innerName: '1.5' } });

			await route.continue({ postData: buildMultipart(forged, boundary) });
		});

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('success');

		const subscribeCalls = getSubscribeCalls(await getMockLog(request));

		expect(subscribeCalls).toHaveLength(1);
		expect(subscribeCalls[0].body.properties.interests).toBeUndefined();
		expect(subscribeCalls[0].body.properties.permissions).toEqual([{ bit: 1, enabled: true }]);
	});

	test('sends integers above 2^53 without rounding', async ({ page, request }) => {
		await openUrl(page, URL);
		await fillValidSubscription(page);
		await routeAgeValue(page, '9007199254740993');

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('success');

		const subscribeCalls = getSubscribeCalls(await getMockLog(request));

		expect(subscribeCalls).toHaveLength(1);
		expect(subscribeCalls[0].rawBody).toMatch(/"age":9007199254740993[,}]/);
	});

	test('rejects a decimal that rounds to an integer without posting to Mail+', async ({ page, request }) => {
		await openUrl(page, URL);
		await fillValidSubscription(page);
		await routeAgeValue(page, '1.0000000000000001');

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('error');
		expect(Object.keys(responseData.data.validation)).toEqual(['age']);
		expect(getSubscribeCalls(await getMockLog(request))).toHaveLength(0);
	});

	test('requests the contact properties once on a cold cache', async ({ page, request }) => {
		await openUrl(page, URL);
		await fillValidSubscription(page);

		// The page render may have warmed the cache already, so start cold right before the submit.
		await resetMock(request);

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('success');

		const propertiesCalls = (await getMockLog(request)).filter((entry) => entry.path.endsWith('/contact/properties/list'));

		expect(propertiesCalls).toHaveLength(1);
	});

	test('shows the e-mail error when Mail+ rejects the address', async ({ page, request }) => {
		await openUrl(page, URL);
		await fillValidSubscription(page, 'rejected@example.com');

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('error');
		await expect(await getFieldError(page, 'email')).not.toBeEmpty();
		expect(getSubscribeCalls(await getMockLog(request))).toHaveLength(1);
	});

	test('fails without subscribing when the contact properties are unavailable', async ({ page, request }) => {
		await resetMock(request, 'properties-fail');
		await openUrl(page, URL);
		await fillValidSubscription(page);

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('error');
		expect(getSubscribeCalls(await getMockLog(request))).toHaveLength(0);
	});

	test('fails without subscribing when the form permission is no longer offered', async ({ page, request }) => {
		await resetMock(request, 'permission-removed');
		await openUrl(page, URL);
		await fillValidSubscription(page);

		const { responseData } = await submitFormAction(page, SUBMIT_URL);

		expect(responseData.status).toBe('error');
		expect(getSubscribeCalls(await getMockLog(request))).toHaveLength(0);
	});
});
