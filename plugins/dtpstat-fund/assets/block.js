/**
 * Блок «Полоса сбора» (dtpstat/fund-bar). Без сборки: глобальные wp.*.
 * Превью рендерит сервер — те же цифры, что на сайте.
 */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var ServerSideRender = wp.serverSideRender;
	var useBlockProps = wp.blockEditor.useBlockProps;

	wp.blocks.registerBlockType( 'dtpstat/fund-bar', {
		apiVersion: 2,
		title: 'Полоса сбора',
		description: 'Прогресс сбора «Поддержать проект». Цифры меняются в «Настройки → Данные сбора».',
		category: 'widgets',
		icon: 'chart-bar',
		keywords: [ 'сбор', 'донат', 'прогресс', 'поддержать' ],
		supports: { html: false },
		edit: function ( props ) {
			return el(
				'div',
				useBlockProps(),
				el( ServerSideRender, { block: 'dtpstat/fund-bar', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
