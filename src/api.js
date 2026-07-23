/**
 * REST helpers for Styble AI.
 */
import apiFetch from '@wordpress/api-fetch';

const NS = 'styble-ai/v1';

export function fetchStatus() {
	return apiFetch({ path: `/${NS}/status` });
}

export function generateContent(body) {
	return apiFetch({
		path: `/${NS}/content`,
		method: 'POST',
		data: body,
	});
}

export function fetchProviders() {
	return apiFetch({ path: `/${NS}/providers` });
}
