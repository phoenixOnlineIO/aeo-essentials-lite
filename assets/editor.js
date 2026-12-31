/* AEO Essentials editor: one interface for the block editor panel and the classic box. */
( function ( wp, config ) {
	const { createElement: el, Fragment, useState, useRef, useEffect, createRoot } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { Button, SelectControl, Notice } = wp.components;
	const { autop, removep } = wp.autop;
	const newId = () => 'r' + Math.random().toString( 36 ).slice( 2, 11 );
	const hasText = ( html ) => new DOMParser().parseFromString( html || '', 'text/html' ).body.textContent.trim() !== '';

	/* Answers are typed as text with simple tags and stored as HTML. */
	function Answer( { id, value, onChange } ) {
		const [ text, setText ] = useState( () => removep( value ) );
		const sent = useRef( value );
		const box = useRef();
		useEffect( () => {
			if ( value !== sent.current ) {
				sent.current = value;
				if ( autop( text ).trim() !== value ) {
					setText( removep( value ) );
				}
			}
		}, [ value ] );
		const change = ( next ) => {
			setText( next );
			sent.current = next.trim() ? autop( next ).trim() : '';
			onChange( sent.current );
		};
		const wrap = ( before, after ) => {
			const { selectionStart: from, selectionEnd: to } = box.current;
			change( text.slice( 0, from ) + before + text.slice( from, to ) + after + text.slice( to ) );
			setTimeout( () => {
				box.current.focus();
				box.current.setSelectionRange( from + before.length, to + before.length );
			} );
		};
		const list = () => {
			const { selectionStart: from, selectionEnd: to } = box.current;
			const items = ( text.slice( from, to ) || '' ).split( /\n+/ ).map( ( line ) => '<li>' + line.trim() + '</li>' ).join( '\n' );
			change( text.slice( 0, from ) + '<ul>\n' + items + '\n</ul>' + text.slice( to ) );
			box.current.focus();
		};
		const link = () => {
			// eslint-disable-next-line no-alert
			const url = window.prompt( __( 'Link address', 'aeo-essentials' ), 'https://' );
			if ( url && /^(https?:|mailto:|tel:)/i.test( url ) ) {
				wrap( '<a href="' + url.replace( /"/g, '%22' ) + '">', '</a>' );
			}
		};
		const tool = ( label, action ) => el( Button, { key: label, variant: 'secondary', size: 'small', onClick: action }, label );
		return el( Fragment, null,
			el( 'div', { className: 'phx-aeo-row__tools', role: 'group', 'aria-label': __( 'Answer formatting', 'aeo-essentials' ) },
				tool( __( 'Bold', 'aeo-essentials' ), () => wrap( '<strong>', '</strong>' ) ),
				tool( __( 'Italic', 'aeo-essentials' ), () => wrap( '<em>', '</em>' ) ),
				tool( __( 'Link', 'aeo-essentials' ), link ),
				tool( __( 'List', 'aeo-essentials' ), list ),
				tool( __( 'Code', 'aeo-essentials' ), () => wrap( '<code>', '</code>' ) )
			),
			el( 'label', { htmlFor: id }, __( 'Answer', 'aeo-essentials' ) ),
			el( 'textarea', { id, ref: box, rows: 4, value: text, onChange: ( event ) => change( event.target.value ) } )
		);
	}

	function Rows( { rows, onChange } ) {
		const root = useRef();
		const [ removed, setRemoved ] = useState( null );
		const [ over, setOver ] = useState( -1 );
		const dragged = useRef( -1 );
		const focus = ( selector ) => setTimeout( () => root.current?.querySelector( selector )?.focus() );
		const edit = ( index, change ) => onChange( rows.map( ( row, i ) => ( i === index ? { ...row, ...change } : row ) ) );
		const move = ( from, to, name ) => {
			if ( to < 0 || to >= rows.length || from === to || from < 0 ) {
				return;
			}
			const next = [ ...rows ];
			next.splice( to, 0, next.splice( from, 1 )[ 0 ] );
			onChange( next );
			/* translators: 1: new position, 2: number of questions. */
			wp.a11y.speak( sprintf( __( 'Moved to position %1$d of %2$d.', 'aeo-essentials' ), to + 1, rows.length ) );
			if ( name ) {
				const other = name === 'up' ? 'down' : 'up';
				const atEnd = to === 0 || to === rows.length - 1;
				focus( `[data-row="${ next[ to ].id }"] [data-move="${ atEnd && ( to === 0 ) === ( name === 'up' ) ? other : name }"]` );
			}
		};
		const add = () => {
			const row = { id: newId(), q: '', a: '' };
			onChange( [ ...rows, row ] );
			focus( `[data-row="${ row.id }"] input` );
		};
		const remove = ( index ) => {
			setRemoved( { row: rows[ index ], index } );
			onChange( rows.filter( ( row, i ) => i !== index ) );
			wp.a11y.speak( __( 'Question deleted. You can undo this.', 'aeo-essentials' ) );
			focus( '.phx-aeo-undo button' );
		};
		const undo = () => {
			const next = [ ...rows ];
			next.splice( removed.index, 0, removed.row );
			onChange( next );
			setRemoved( null );
			wp.a11y.speak( __( 'Question restored.', 'aeo-essentials' ) );
			focus( `[data-row="${ removed.row.id }"] input` );
		};
		return el( 'div', { ref: root },
			removed && el( 'div', { className: 'phx-aeo-undo' }, el( Notice, { status: 'info', isDismissible: false, actions: [ { label: __( 'Undo', 'aeo-essentials' ), onClick: undo } ] }, __( 'Question deleted.', 'aeo-essentials' ) ) ),
			rows.map( ( row, index ) => {
				const base = 'phx-aeo-' + row.id;
				/* translators: %d: question number. */
				const title = sprintf( __( 'Question %d', 'aeo-essentials' ), index + 1 );
				const missing = ! ( row.q || '' ).trim() ? __( 'Add a question. Readers will not see this row yet.', 'aeo-essentials' ) : ! hasText( row.a ) && __( 'Add an answer. Readers will not see this row yet.', 'aeo-essentials' );
				const icon = ( name, symbol, label, to ) => el( Button, { size: 'small', 'data-move': name, 'aria-label': title + ': ' + label, 'aria-disabled': to < 0 || to >= rows.length, onClick: () => move( index, to, name ) }, symbol );
				return el( 'div', {
					key: row.id, 'data-row': row.id, role: 'group', 'aria-label': title,
					className: 'phx-aeo-row' + ( over === index ? ' is-over' : '' ),
					onDragOver: ( event ) => { if ( dragged.current > -1 ) { event.preventDefault(); setOver( index ); } },
					onDrop: ( event ) => { if ( dragged.current > -1 ) { event.preventDefault(); move( dragged.current, index ); dragged.current = -1; setOver( -1 ); } },
				},
					el( 'div', { className: 'phx-aeo-row__bar' },
						el( 'span', { className: 'phx-aeo-row__grip', draggable: true, 'aria-hidden': true, title: __( 'Drag to move', 'aeo-essentials' ), onDragStart: ( event ) => { dragged.current = index; event.dataTransfer.setData( 'text/plain', '' ); }, onDragEnd: () => { dragged.current = -1; setOver( -1 ); } }, '⠿' ),
						el( 'strong', null, title ),
						icon( 'up', '↑', __( 'move up', 'aeo-essentials' ), index - 1 ),
						icon( 'down', '↓', __( 'move down', 'aeo-essentials' ), index + 1 ),
						el( Button, { size: 'small', isDestructive: true, 'aria-label': title + ': ' + __( 'delete', 'aeo-essentials' ), onClick: () => remove( index ) }, __( 'Delete', 'aeo-essentials' ) )
					),
					el( 'label', { htmlFor: base + '-q' }, __( 'Question', 'aeo-essentials' ) ),
					el( 'input', { type: 'text', id: base + '-q', value: row.q || '', 'aria-describedby': missing ? base + '-n' : undefined, onChange: ( event ) => edit( index, { q: event.target.value } ) } ),
					el( Answer, { id: base + '-a', value: row.a || '', onChange: ( a ) => edit( index, { a } ) } ),
					missing && el( 'p', { className: 'phx-aeo-row__note', id: base + '-n' }, missing )
				);
			} ),
			el( Button, { variant: 'secondary', onClick: add, 'data-add': true }, __( 'Add question', 'aeo-essentials' ) )
		);
	}

	const NAMES = {
		author_box: { show: __( 'Show after the content', 'aeo-essentials' ), hide: __( 'Do not add automatically', 'aeo-essentials' ) },
		faq_placement: { auto: __( 'Show after the content', 'aeo-essentials' ), manual: __( 'Only where I place them', 'aeo-essentials' ), none: __( 'Do not display', 'aeo-essentials' ) },
		author_data: { include: __( 'Include if readers can see it', 'aeo-essentials' ), omit: __( 'Leave out', 'aeo-essentials' ) },
		entity: { none: __( 'Just a page', 'aeo-essentials' ), BlogPosting: __( 'Blog post', 'aeo-essentials' ), Article: __( 'Article', 'aeo-essentials' ), NewsArticle: __( 'News article', 'aeo-essentials' ), TechArticle: __( 'Technical article', 'aeo-essentials' ), Report: __( 'Report', 'aeo-essentials' ), CreativeWork: __( 'Other written or creative work', 'aeo-essentials' ), other: __( 'Something else, such as a product or event', 'aeo-essentials' ) },
		page_type: { WebPage: __( 'Ordinary page', 'aeo-essentials' ), AboutPage: __( 'About page', 'aeo-essentials' ), ContactPage: __( 'Contact page', 'aeo-essentials' ) },
	};
	function Choice( { name, label, item, onChange } ) {
		const base = config.defaults[ name ];
		const from = base.source === 'type' ? __( 'content type', 'aeo-essentials' ) : __( 'site', 'aeo-essentials' );
		const options = Object.entries( NAMES[ name ] ).map( ( [ value, text ] ) => ( { value, label: text } ) );
		/* translators: 1: current default, 2: where it comes from. */
		options.unshift( { value: '', label: sprintf( __( 'Use default: %1$s (from the %2$s)', 'aeo-essentials' ), NAMES[ name ][ base.value ], from ) } );
		return el( SelectControl, { label, value: item[ name ] || '', options, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, onChange: ( value ) => {
			const next = { ...item };
			delete next[ name ];
			onChange( value ? { ...next, [ name ]: value } : next );
		} } );
	}

	function AuthorChoice( { item, onChange } ) {
		const [ people, setPeople ] = useState( null );
		useEffect( () => {
			wp.apiFetch( { path: '/wp/v2/users?capabilities=edit_posts&per_page=100&_fields=id,name' } ).then( setPeople, () => setPeople( [] ) );
		}, [] );
		const chosen = item.authors || [];
		if ( ! people || chosen.length > 1 ) {
			return null;
		}
		const options = people.map( ( person ) => ( { value: String( person.id ), label: person.name } ) );
		if ( chosen[ 0 ] && ! people.some( ( person ) => person.id === chosen[ 0 ] ) ) {
			options.unshift( { value: String( chosen[ 0 ] ), label: sprintf( /* translators: %d: user ID. */ __( 'User %d', 'aeo-essentials' ), chosen[ 0 ] ) } );
		}
		options.unshift( { value: '', label: __( 'Use the item’s author', 'aeo-essentials' ) } );
		return el( SelectControl, { label: __( 'Author shown', 'aeo-essentials' ), value: chosen[ 0 ] ? String( chosen[ 0 ] ) : '', options, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, onChange: ( value ) => {
			const next = { ...item };
			delete next.authors;
			onChange( value ? { ...next, authors: [ Number( value ) ] } : next );
		} } );
	}

	function Fields( { rows, item, setRows, setItem, status } ) {
		return el( Fragment, null,
			config.faqs && el( Fragment, null,
				el( 'h3', null, __( 'FAQs', 'aeo-essentials' ) ),
				el( Rows, { rows, onChange: setRows } ),
				el( 'div', { style: { marginTop: '16px' } }, el( Choice, { name: 'faq_placement', label: __( 'Where FAQs appear', 'aeo-essentials' ), item, onChange: setItem } ) ),
				status && el( 'p', { className: 'phx-aeo-status' }, status )
			),
			config.authors && el( Fragment, null,
				el( 'h3', null, __( 'Author', 'aeo-essentials' ) ),
				el( Choice, { name: 'author_box', label: __( 'Author box', 'aeo-essentials' ), item, onChange: setItem } ),
				config.pickAuthor && el( 'div', { style: { marginTop: '16px' } }, el( AuthorChoice, { item, onChange: setItem } ) )
			),
			config.graph && el( Fragment, null,
				el( 'h3', null, __( 'Page data', 'aeo-essentials' ) ),
				config.isPage && el( Choice, { name: 'page_type', label: __( 'Kind of page', 'aeo-essentials' ), item, onChange: setItem } ),
				el( Choice, { name: 'entity', label: __( 'What this item is', 'aeo-essentials' ), item, onChange: setItem } ),
				el( Choice, { name: 'author_data', label: __( 'Author in page data', 'aeo-essentials' ), item, onChange: setItem } )
			)
		);
	}
	const asObject = ( value ) => ( value && ! Array.isArray( value ) ? value : {} );
	const withIds = ( rows ) => ( Array.isArray( rows ) ? rows : [] ).map( ( row ) => ( row.id ? row : { ...row, id: newId() } ) );

	/* Classic box: hidden fields carry the values, so saving works like any other form. */
	const box = document.getElementById( 'phx-aeo-essentials-box' );
	if ( box ) {
		const fields = { rows: document.getElementById( config.faqKey ), item: document.getElementById( config.itemKey ) };
		const Box = () => {
			const [ rows, setRows ] = useState( () => withIds( JSON.parse( fields.rows.value ) ) );
			const [ item, setItem ] = useState( () => asObject( JSON.parse( fields.item.value ) ) );
			const keep = ( field, set ) => ( value ) => {
				field.value = JSON.stringify( value );
				set( value );
			};
			return el( Fields, { rows, item, setRows: keep( fields.rows, setRows ), setItem: keep( fields.item, setItem ) } );
		};
		createRoot( box ).render( el( Box ) );
	}

	/* Block editor panel. */
	if ( config.panel ) {
		const { useSelect, useDispatch } = wp.data;
		const Panel = () => {
			const { meta, content } = useSelect( ( select ) => {
				const editor = select( 'core/editor' );
				return { meta: editor.getEditedPostAttribute( 'meta' ) || {}, content: editor.getEditedPostContent() };
			}, [] );
			const { editPost } = useDispatch( 'core/editor' );
			const item = asObject( meta[ config.itemKey ] );
			const placement = item.faq_placement || config.defaults.faq_placement.value;
			const placed = /<!-- wp:phx-aeo-essentials\/faqs |\[phx_aeo_essentials_faqs[\s\]]/.test( content );
			let status = __( 'Not confirmed: FAQs appear only if a template places them.', 'aeo-essentials' );
			if ( placement === 'none' ) {
				status = __( 'FAQs are not displayed on this item.', 'aeo-essentials' );
			} else if ( placed ) {
				status = __( 'FAQs are placed in this content.', 'aeo-essentials' );
			} else if ( placement === 'auto' ) {
				status = __( 'FAQs appear automatically after the content.', 'aeo-essentials' );
			}
			const set = ( key ) => ( value ) => editPost( { meta: { [ key ]: value } } );
			return el( wp.editor.PluginDocumentSettingPanel, { name: 'phx-aeo-essentials', title: __( 'AEO Essentials', 'aeo-essentials' ) },
				el( Fields, { rows: withIds( meta[ config.faqKey ] ), item, setRows: set( config.faqKey ), setItem: set( config.itemKey ), status } )
			);
		};
		wp.plugins.registerPlugin( 'phx-aeo-essentials', { render: Panel, icon: null } );
	}

	/* Blocks. */
	if ( wp.blocks && wp.blockEditor && wp.serverSideRender ) {
		const block = ( name, icon, empty ) => wp.blocks.registerBlockType( name, {
			icon,
			edit: ( { attributes, context } ) => el( 'div', wp.blockEditor.useBlockProps(),
				el( wp.serverSideRender, { block: name, attributes: { ...attributes, itemId: attributes.itemId || context.postId || 0 }, EmptyResponsePlaceholder: () => el( 'p', null, empty ) } )
			),
			save: () => null,
		} );
		if ( config.faqs ) {
			block( 'phx-aeo-essentials/faqs', 'editor-help', __( 'This item’s saved FAQs appear here.', 'aeo-essentials' ) );
		}
		if ( config.authors ) {
			block( 'phx-aeo-essentials/author', 'admin-users', __( 'The author box appears here.', 'aeo-essentials' ) );
		}
	}
} )( window.wp, window.phxAeoEssentials );
