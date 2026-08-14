/**
 * Searchable Font Select component.
 *
 * A dropdown with search functionality for font selection.
 * Displays fonts in categories: System (Sans-Serif, Serif, Monospace) and the
 * families bundled with the plugin. Supports keyboard navigation with live preview.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useRef, useEffect, useMemo, useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * SearchableFontSelect component.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Current font value.
 * @param {Function} props.onChange Change handler.
 * @return {JSX.Element} SearchableFontSelect component.
 */
export default function SearchableFontSelect( { value, onChange } ) {
	const [ isOpen, setIsOpen ] = useState( false );
	const [ searchTerm, setSearchTerm ] = useState( '' );
	const [ highlightedIndex, setHighlightedIndex ] = useState( -1 );
	const containerRef = useRef( null );
	const triggerRef = useRef( null );
	const searchInputRef = useRef( null );
	const optionsRef = useRef( null );
	const optionRefs = useRef( [] );

	// Get fonts data from localized script
	const fontsData = window.wpinvoiceProEditor?.fonts || {};

	// Build categorized font list
	const categorizedFonts = useMemo( () => {
		const categories = [];

		// Default option
		categories.push( {
			label: __( 'Default', 'rockythemes-invoice-builder-for-woocommerce' ),
			fonts: [ { value: '', label: __( 'Default (inherit)', 'rockythemes-invoice-builder-for-woocommerce' ) } ],
		} );

		// System Fonts (web-safe; sans-serif, serif and monospace merged into one group).
		const systemFonts = fontsData.system || {};
		const systemList = [
			...( systemFonts.sansSerif || [] ),
			...( systemFonts.serif || [] ),
			...( systemFonts.monospace || [] ),
		];
		if ( systemList.length > 0 ) {
			categories.push( {
				label: __( 'System Fonts', 'rockythemes-invoice-builder-for-woocommerce' ),
				fonts: systemList,
			} );
		}

		// Families that ship with the plugin.
		const bundledFonts = fontsData.google || [];
		if ( bundledFonts.length > 0 ) {
			categories.push( {
				label: __( 'Bundled Fonts', 'rockythemes-invoice-builder-for-woocommerce' ),
				fonts: bundledFonts.map( ( fontName ) => ( {
					value: `"${ fontName }", sans-serif`,
					label: fontName,
				} ) ),
			} );
		}

		return categories;
	}, [ fontsData ] );

	// Calculate total fonts for search threshold
	const totalFonts = useMemo( () => {
		return categorizedFonts.reduce( ( sum, cat ) => sum + cat.fonts.length, 0 );
	}, [ categorizedFonts ] );

	// Filter fonts based on search term, capping the (huge) Google Fonts group so
	// we never render ~1900 option buttons at once.
	const filteredFonts = useMemo( () => {
		const term = searchTerm.toLowerCase().trim();


		if ( ! term ) {
			return categorizedFonts;
		}

		return categorizedFonts
			.map( ( category ) => ( {
				...category,
				fonts: category.fonts.filter( ( font ) =>
					font.label.toLowerCase().includes( term )
				),
			} ) )
			.filter( ( category ) => category.fonts.length > 0 );
	}, [ categorizedFonts, searchTerm ] );

	// Create flat list of fonts for keyboard navigation (filtered by search)
	const flatFontList = useMemo( () => {
		const fonts = [];
		filteredFonts.forEach( ( category ) => {
			category.fonts.forEach( ( font ) => {
				fonts.push( font );
			} );
		} );
		return fonts;
	}, [ filteredFonts ] );

	// Full flat list for closed-state navigation (ignores search filter)
	const allFontsList = useMemo( () => {
		const fonts = [];
		categorizedFonts.forEach( ( category ) => {
			category.fonts.forEach( ( font ) => {
				fonts.push( font );
			} );
		} );
		return fonts;
	}, [ categorizedFonts ] );

	// Get current font label
	const currentFontLabel = useMemo( () => {
		if ( ! value ) {
			return __( 'Default (inherit)', 'rockythemes-invoice-builder-for-woocommerce' );
		}

		// Search through all categories
		for ( const category of categorizedFonts ) {
			const found = category.fonts.find( ( font ) => font.value === value );
			if ( found ) {
				return found.label;
			}
		}

		// If not found, try to extract font name from CSS value
		const match = value.match( /^["']?([^"',]+)/ );
		return match ? match[ 1 ] : value;
	}, [ value, categorizedFonts ] );

	// Find current value index in flat list
	const currentValueIndex = useMemo( () => {
		return flatFontList.findIndex( ( font ) => font.value === value );
	}, [ flatFontList, value ] );

	// Close dropdown when clicking outside
	useEffect( () => {
		const handleClickOutside = ( event ) => {
			if ( containerRef.current && ! containerRef.current.contains( event.target ) ) {
				setIsOpen( false );
				setSearchTerm( '' );
				setHighlightedIndex( -1 );
			}
		};

		if ( isOpen ) {
			document.addEventListener( 'mousedown', handleClickOutside );
		}

		return () => {
			document.removeEventListener( 'mousedown', handleClickOutside );
		};
	}, [ isOpen ] );

	/**
	 * Move an option into view inside the list, and nowhere else.
	 *
	 * scrollIntoView() scrolls every scrollable ancestor, so revealing an option
	 * also scrolled the properties panel and the page: opening the dropdown threw
	 * the panel down and left the list itself sitting off the top of the screen.
	 *
	 * @param {HTMLElement} option          The option to reveal.
	 * @param {Object}      options         Scrolling options.
	 * @param {boolean}     options.toTop   Put the option at the top of the list,
	 *                                      rather than moving as little as possible.
	 * @param {boolean}     options.smooth  Animate the scroll.
	 */
	const revealOption = useCallback( ( option, { toTop = false, smooth = false } = {} ) => {
		const list = optionsRef.current;
		if ( ! list || ! option ) {
			return;
		}

		const listBox = list.getBoundingClientRect();
		const optionBox = option.getBoundingClientRect();

		let delta = 0;
		if ( toTop || optionBox.top < listBox.top ) {
			delta = optionBox.top - listBox.top;
		} else if ( optionBox.bottom > listBox.bottom ) {
			delta = optionBox.bottom - listBox.bottom;
		}

		if ( delta ) {
			list.scrollTo( {
				top: list.scrollTop + delta,
				behavior: smooth ? 'smooth' : 'auto',
			} );
		}
	}, [] );

	// Focus search input when dropdown opens and set initial highlighted index
	useEffect( () => {
		if ( isOpen ) {
			// Set highlighted index to current value
			const initialIndex = currentValueIndex >= 0 ? currentValueIndex : 0;
			setHighlightedIndex( initialIndex );

			// Focus search input if search is visible
			if ( searchInputRef.current && totalFonts > 20 ) {
				searchInputRef.current.focus();
			}

			// Put the selected font at the top of the list, once it has rendered.
			setTimeout( () => {
				revealOption( optionRefs.current[ initialIndex ], { toTop: true } );
			}, 10 );
		}
	}, [ isOpen, currentValueIndex, totalFonts, revealOption ] );

	// Reset highlighted index when search changes
	useEffect( () => {
		if ( searchTerm ) {
			setHighlightedIndex( 0 );
		}
	}, [ searchTerm ] );

	// Scroll highlighted option into view during keyboard navigation
	useEffect( () => {
		// Skip if dropdown just opened (handled above with 'start')
		if ( ! isOpen ) {
			return;
		}
		if ( highlightedIndex >= 0 ) {
			revealOption( optionRefs.current[ highlightedIndex ], { smooth: true } );
		}
	}, [ highlightedIndex, isOpen, revealOption ] );

	// Handle font selection
	const handleSelect = useCallback( ( fontValue ) => {
		onChange( fontValue );
		setIsOpen( false );
		setSearchTerm( '' );
		setHighlightedIndex( -1 );
		// Keep focus on trigger for continued keyboard navigation
		if ( triggerRef.current ) {
			triggerRef.current.focus();
		}
	}, [ onChange ] );

	// Handle keyboard navigation
	const handleKeyDown = useCallback( ( e ) => {
		if ( ! isOpen ) {
			// Navigate through fonts without opening dropdown
			if ( e.key === 'ArrowDown' ) {
				e.preventDefault();
				const currentIdx = allFontsList.findIndex( ( f ) => f.value === value );
				const nextIdx = currentIdx + 1 >= allFontsList.length ? 0 : currentIdx + 1;
				onChange( allFontsList[ nextIdx ].value );
				return;
			}
			if ( e.key === 'ArrowUp' ) {
				e.preventDefault();
				const currentIdx = allFontsList.findIndex( ( f ) => f.value === value );
				const nextIdx = currentIdx - 1 < 0 ? allFontsList.length - 1 : currentIdx - 1;
				onChange( allFontsList[ nextIdx ].value );
				return;
			}
			// Open dropdown on Enter or Space
			if ( e.key === 'Enter' || e.key === ' ' ) {
				e.preventDefault();
				setIsOpen( true );
			}
			return;
		}

		switch ( e.key ) {
			case 'Escape':
				e.preventDefault();
				setIsOpen( false );
				setSearchTerm( '' );
				setHighlightedIndex( -1 );
				break;

			case 'ArrowDown':
				e.preventDefault();
				setHighlightedIndex( ( prev ) => {
					const next = prev + 1;
					if ( next >= flatFontList.length ) {
						return 0; // Wrap to start
					}
					return next;
				} );
				// Apply font immediately for live preview
				if ( highlightedIndex + 1 < flatFontList.length ) {
					onChange( flatFontList[ highlightedIndex + 1 ].value );
				} else if ( flatFontList.length > 0 ) {
					onChange( flatFontList[ 0 ].value );
				}
				break;

			case 'ArrowUp':
				e.preventDefault();
				setHighlightedIndex( ( prev ) => {
					const next = prev - 1;
					if ( next < 0 ) {
						return flatFontList.length - 1; // Wrap to end
					}
					return next;
				} );
				// Apply font immediately for live preview
				if ( highlightedIndex - 1 >= 0 ) {
					onChange( flatFontList[ highlightedIndex - 1 ].value );
				} else if ( flatFontList.length > 0 ) {
					onChange( flatFontList[ flatFontList.length - 1 ].value );
				}
				break;

			case 'Enter':
				e.preventDefault();
				if ( highlightedIndex >= 0 && flatFontList[ highlightedIndex ] ) {
					handleSelect( flatFontList[ highlightedIndex ].value );
				}
				break;

			case 'Tab':
				// Close dropdown on tab
				setIsOpen( false );
				setSearchTerm( '' );
				setHighlightedIndex( -1 );
				break;
		}
	}, [ isOpen, allFontsList, flatFontList, highlightedIndex, value, onChange, handleSelect ] );

	// Show search only if many fonts
	const showSearch = totalFonts > 20;

	// Track option index across categories
	let optionIndex = -1;

	return (
		<div
			ref={ containerRef }
			className="wpinvoice-font-select"
			onKeyDown={ handleKeyDown }
			tabIndex={ 0 }
		>
			<button
				ref={ triggerRef }
				type="button"
				className="wpinvoice-font-select-trigger"
				onClick={ () => setIsOpen( ! isOpen ) }
				onKeyDown={ handleKeyDown }
				style={ { fontFamily: value || 'inherit' } }
			>
				<span className="wpinvoice-font-select-label">{ currentFontLabel }</span>
				<span className="wpinvoice-font-select-arrow">
					<span className={ `dashicons dashicons-arrow-${ isOpen ? 'up' : 'down' }-alt2` }></span>
				</span>
			</button>

			{ isOpen && (
				<div className="wpinvoice-font-select-dropdown">
					{ showSearch && (
						<div className="wpinvoice-font-select-search">
							<input
								ref={ searchInputRef }
								type="text"
								placeholder={ __( 'Search fonts...', 'rockythemes-invoice-builder-for-woocommerce' ) }
								value={ searchTerm }
								onChange={ ( e ) => setSearchTerm( e.target.value ) }
							/>
							{ searchTerm && (
								<button
									type="button"
									className="wpinvoice-font-select-clear"
									onClick={ () => setSearchTerm( '' ) }
								>
									<span className="dashicons dashicons-no-alt"></span>
								</button>
							) }
						</div>
					) }

					<div className="wpinvoice-font-select-options" ref={ optionsRef }>
						{ filteredFonts.length === 0 ? (
							<div className="wpinvoice-font-select-no-results">
								{ __( 'No fonts found', 'rockythemes-invoice-builder-for-woocommerce' ) }
							</div>
						) : (
							filteredFonts.map( ( category ) => (
								<div key={ category.label } className="wpinvoice-font-select-group">
									<div className="wpinvoice-font-select-group-label">
										{ category.label }
									</div>
									{ category.fonts.map( ( font ) => {
										optionIndex++;
										const currentIndex = optionIndex;
										const isHighlighted = currentIndex === highlightedIndex;
										const isSelected = value === font.value;

										return (
											<button
												key={ font.value }
												ref={ ( el ) => ( optionRefs.current[ currentIndex ] = el ) }
												type="button"
												className={ `wpinvoice-font-select-option ${ isSelected ? 'is-selected' : '' } ${ isHighlighted ? 'is-highlighted' : '' }` }
												style={ { fontFamily: font.value || 'inherit' } }
												onClick={ () => handleSelect( font.value ) }
												onMouseEnter={ () => {
													setHighlightedIndex( currentIndex );
												} }
											>
												{ font.label }
												{ isSelected && (
													<span className="dashicons dashicons-yes"></span>
												) }
											</button>
										);
									} ) }
								</div>
							) )
						) }
					</div>

					<div className="wpinvoice-font-select-hint">
						<div className="wpinvoice-font-select-hint-item">
							<div className="wpinvoice-font-select-hint-keyboard-arrows">
								<span className="dashicons dashicons-arrow-up-alt2"></span>
								<span className="dashicons dashicons-arrow-down-alt2"></span>
							</div>
							<span>{ __( 'to navigate', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
						</div>
						<div className="wpinvoice-font-select-enter-item">
							<span className="wpinvoice-font-select-hint-key">Enter</span>
							<span>{ __( 'to select', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
						</div>
						<div className="wpinvoice-font-select-esc-item">
							<span className="wpinvoice-font-select-hint-key">Esc</span>
							<span>{ __( 'to close', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
						</div>
					</div>
				</div>
			) }
		</div>
	);
}
