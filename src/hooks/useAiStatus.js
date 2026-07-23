/**
 * AI status hook.
 */
import { useState, useEffect, useCallback } from '@wordpress/element';
import { fetchStatus } from '../api';

const bootStatus =
	typeof window !== 'undefined' && window.stybleAiEditor && window.stybleAiEditor.status
		? window.stybleAiEditor.status
		: null;

export default function useAiStatus() {
	const [status, setStatus] = useState(bootStatus);
	const [loading, setLoading] = useState(!bootStatus);
	const [error, setError] = useState(null);

	const refresh = useCallback(() => {
		setLoading(true);
		setError(null);
		return fetchStatus()
			.then((data) => {
				setStatus(data);
				return data;
			})
			.catch((err) => {
				setError(err?.message || String(err));
				return null;
			})
			.finally(() => setLoading(false));
	}, []);

	useEffect(() => {
		refresh();
	}, [refresh]);

	return { status, loading, error, refresh };
}
