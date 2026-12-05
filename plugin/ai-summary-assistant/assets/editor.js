/**
 * Panel "Resumen con IA" en la barra lateral del editor de bloques.
 *
 * Sin paso de build: usa los paquetes globales de WordPress (wp.plugins, wp.element...).
 * Las dependencias se declaran en PHP (EditorAssets::enqueue) para que WordPress las cargue antes.
 */
( function ( wp ) {
	const { registerPlugin } = wp.plugins;
	const { PluginDocumentSettingPanel } = wp.editor;
	const { Button, Spinner } = wp.components;
	const { createElement: el, useState } = wp.element;
	const { useSelect, useDispatch, select } = wp.data;
	const apiFetch = wp.apiFetch;
	const { __ } = wp.i18n;

	const DOMAIN = 'ai-summary-assistant';

	function SummaryPanel() {
		const [ loading, setLoading ] = useState( false );
		const [ summary, setSummary ] = useState( '' );
		const [ error, setError ] = useState( '' );

		// useSelect lee datos del "store" de WordPress y re-renderiza si cambian.
		const { postId, supportsExcerpt } = useSelect( ( sel ) => {
			const editor = sel( 'core/editor' );
			const postType = sel( 'core' ).getPostType( editor.getCurrentPostType() );
			return {
				postId: editor.getCurrentPostId(),
				supportsExcerpt: Boolean( postType && postType.supports && postType.supports.excerpt ),
			};
		}, [] );
		const { editPost } = useDispatch( 'core/editor' );

		function summarize() {
			setLoading( true );
			setError( '' );
			setSummary( '' );

			apiFetch( {
				path: '/aisa/v1/summarize',
				method: 'POST',
				data: {
					post_id: postId,
					// Contenido actual del editor, aunque no se haya guardado todavia.
					content: select( 'core/editor' ).getEditedPostContent(),
				},
			} )
				.then( ( response ) => setSummary( response.summary ) )
				.catch( ( err ) => setError( err && err.message ? err.message : __( 'Error desconocido.', DOMAIN ) ) )
				.finally( () => setLoading( false ) );
		}

		return el(
			PluginDocumentSettingPanel,
			{ name: 'aisa-summary', title: __( 'Resumen con IA', DOMAIN ), className: 'aisa-summary-panel' },
			el(
				Button,
				{ variant: 'secondary', onClick: summarize, disabled: loading || ! postId },
				loading ? __( 'Resumiendo...', DOMAIN ) : __( 'Resumir', DOMAIN )
			),
			loading && el( Spinner ),
			// React escapa el texto: aunque la respuesta contuviera HTML, se mostraria literal.
			summary && el( 'p', { className: 'aisa-summary-text', style: { marginTop: '12px' } }, summary ),
			summary &&
				supportsExcerpt &&
				el(
					Button,
					{ variant: 'link', onClick: () => editPost( { excerpt: summary } ) },
					__( 'Usar como extracto', DOMAIN )
				),
			error && el( 'p', { className: 'aisa-summary-error', role: 'alert', style: { color: '#b32d2e', marginTop: '12px' } }, error )
		);
	}

	registerPlugin( 'ai-summary-assistant', { render: SummaryPanel } );
} )( window.wp );
