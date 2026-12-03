/**
 * Панель «Оформление страницы» в редакторе блоков (без сборки, глобальные wp.*).
 * Флажки пишут мета-поля страницы (_dtp_hide_title и др.), их читают шаблоны темы.
 */
( function ( wp, options ) {
	'use strict';
	if ( ! wp || ! wp.plugins || ! options ) return;
	var el = wp.element.createElement;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;
	var CheckboxControl = wp.components.CheckboxControl;
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) ||
		( wp.editPost && wp.editPost.PluginDocumentSettingPanel );
	if ( ! Panel ) return;

	function PageOptions() {
		var meta = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
		}, [] );
		var editPost = useDispatch( 'core/editor' ).editPost;
		return el(
			Panel,
			{ name: 'dtpstat-page-options', title: 'Оформление страницы' },
			Object.keys( options ).map( function ( key ) {
				return el( CheckboxControl, {
					key: key,
					label: options[ key ],
					checked: !! meta[ key ],
					onChange: function ( value ) {
						var patch = {};
						patch[ key ] = value;
						editPost( { meta: patch } );
					}
				} );
			} )
		);
	}

	wp.plugins.registerPlugin( 'dtpstat-page-options', { render: PageOptions, icon: null } );
} )( window.wp, window.dtpstatPageOptions );
