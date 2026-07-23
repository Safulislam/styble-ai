/**
 * Styble AI editor entry — PluginSidebar shell.
 */
import { registerPlugin } from '@wordpress/plugins';
import AiSidebar from './components/AiSidebar';
import './editor.scss';

registerPlugin('styble-ai', {
	render: AiSidebar,
	icon: 'superhero',
});
