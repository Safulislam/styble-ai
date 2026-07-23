/**
 * Styble AI PluginSidebar — Phase 0 shell + mock content smoke test.
 */
import { __ } from '@wordpress/i18n';
import { PluginSidebar, PluginSidebarMoreMenuItem } from '@wordpress/edit-post';
import { PanelBody, Button, Notice, Spinner } from '@wordpress/components';
import { useState } from '@wordpress/element';
import useAiStatus from '../hooks/useAiStatus';
import { generateContent } from '../api';

function StatusChip({ status, loading }) {
	if (loading && !status) {
		return <span className="styble-ai-chip styble-ai-chip--muted">{__('Checking…', 'styble-ai')}</span>;
	}
	if (!status) {
		return <span className="styble-ai-chip styble-ai-chip--error">{__('Unavailable', 'styble-ai')}</span>;
	}
	if (!status.configured) {
		return <span className="styble-ai-chip styble-ai-chip--warn">{__('Not configured', 'styble-ai')}</span>;
	}
	const label = status.mock
		? __('Mock', 'styble-ai')
		: `${status.provider || 'byok'}${status.model ? ` · ${status.model}` : ''}`;
	return <span className="styble-ai-chip styble-ai-chip--ok">{label}</span>;
}

export default function AiSidebar() {
	const { status, loading, error, refresh } = useAiStatus();
	const [busy, setBusy] = useState(false);
	const [result, setResult] = useState(null);
	const [requestError, setRequestError] = useState(null);

	const onMockGenerate = () => {
		setBusy(true);
		setRequestError(null);
		setResult(null);
		generateContent({
			action: 'generate',
			tone: 'professional',
			prompt: 'Landing hero',
			context: {
				block: 'advanced-text',
				fields: ['heading', 'subHeading', 'cta'],
				current: {},
			},
			locale: 'en',
		})
			.then((data) => setResult(data))
			.catch((err) => setRequestError(err?.message || String(err)))
			.finally(() => setBusy(false));
	};

	return (
		<>
			<PluginSidebarMoreMenuItem target="styble-ai-sidebar" icon="superhero">
				{__('Styble AI', 'styble-ai')}
			</PluginSidebarMoreMenuItem>
			<PluginSidebar name="styble-ai-sidebar" title={__('Styble AI', 'styble-ai')} icon="superhero">
				<div className="styble-ai-sidebar">
					<div className="styble-ai-sidebar__header">
						<strong>{__('Status', 'styble-ai')}</strong>
						<StatusChip status={status} loading={loading} />
					</div>

					{(error || requestError) && (
						<Notice status="error" isDismissible={false}>
							{error || requestError}
						</Notice>
					)}

					<PanelBody title={__('Phase 0 — foundations', 'styble-ai')} initialOpen={true}>
						<p className="styble-ai-sidebar__help">
							{__(
								'Content, layout, and page tools land in later phases. Use Mock mode to verify the REST round-trip.',
								'styble-ai'
							)}
						</p>
						{status?.settingsUrl && (
							<p>
								<a href={status.settingsUrl}>{__('Open Styble AI settings', 'styble-ai')}</a>
							</p>
						)}
						<div className="styble-ai-sidebar__actions">
							<Button variant="secondary" onClick={refresh} disabled={loading}>
								{__('Refresh status', 'styble-ai')}
							</Button>
							<Button variant="primary" onClick={onMockGenerate} disabled={busy || !status?.configured}>
								{busy ? <Spinner /> : __('Test content (mock/BYOK)', 'styble-ai')}
							</Button>
						</div>
						{result && (
							<pre className="styble-ai-sidebar__result">{JSON.stringify(result, null, 2)}</pre>
						)}
					</PanelBody>
				</div>
			</PluginSidebar>
		</>
	);
}
