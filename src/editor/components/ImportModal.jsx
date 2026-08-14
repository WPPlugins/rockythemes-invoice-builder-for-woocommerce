/**
 * Import Modal component.
 *
 * Allows importing a template from JSON file or predefined templates.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useRef, useMemo, useEffect, createPortal } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { useDispatch } from 'react-redux';
import { loadTemplate } from '../store/templateSlice';
import { useDialog } from '../contexts/DialogContext';
import JSZip from 'jszip';

/**
 * Get the current resolved theme from localStorage.
 *
 * @return {string} The resolved theme ('light' or 'dark').
 */
const getResolvedTheme = () => {
	try {
		const stored = window.localStorage.getItem( 'wpinvoice-editor-theme' ) || 'dark';
		if ( stored === 'system' ) {
			return window.matchMedia?.( '(prefers-color-scheme: light)' ).matches ? 'light' : 'dark';
		}
		return stored;
	} catch {
		return 'dark';
	}
};

/**
 * ImportModal component.
 *
 * @param {Object}   props         Component props.
 * @param {boolean}  props.isOpen  Whether modal is open.
 * @param {Function} props.onClose Close handler.
 * @return {JSX.Element|null} ImportModal component.
 */
export default function ImportModal( { isOpen, onClose } ) {
	const dispatch = useDispatch();
	const dialog = useDialog();
	const fileInputRef = useRef( null );

	// Tab state
	const [ activeTab, setActiveTab ] = useState( 'local' ); // 'local' or 'predefined'

	// Local file state
	const [ selectedFile, setSelectedFile ] = useState( null );
	const [ importData, setImportData ] = useState( null );
	const [ isImporting, setIsImporting ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ importMode, setImportMode ] = useState( 'new' ); // 'new' or 'replace'

	// Predefined templates state
	const [ templates, setTemplates ] = useState( [] );
	const [ categories, setCategories ] = useState( {} );
	const [ activeCategory, setActiveCategory ] = useState( 'all' );
	const [ selectedTemplate, setSelectedTemplate ] = useState( null );
	const [ isLoadingTemplates, setIsLoadingTemplates ] = useState( false );
	const [ previewTemplate, setPreviewTemplate ] = useState( null );

	// Get resolved theme for modal styling
	const resolvedTheme = useMemo( () => getResolvedTheme(), [ isOpen ] );
	const overlayClassName = `wpinvoice-modal-overlay${ resolvedTheme === 'light' ? ' theme-light' : '' }`;

	// Fetch predefined templates when tab switches to predefined
	useEffect( () => {
		if ( isOpen && activeTab === 'predefined' && templates.length === 0 ) {
			fetchPredefinedTemplates();
		}
	}, [ isOpen, activeTab ] );

	// Reset state when modal closes
	useEffect( () => {
		if ( ! isOpen ) {
			setActiveTab( 'local' );
			setSelectedFile( null );
			setImportData( null );
			setError( '' );
			setImportMode( 'new' );
			setSelectedTemplate( null );
			setActiveCategory( 'all' );
			setPreviewTemplate( null );
		}
	}, [ isOpen ] );

	// Filter templates by category - must be before early return to maintain hook order
	const filteredTemplates = useMemo( () => {
		if ( activeCategory === 'all' ) {
			return templates;
		}
		return templates.filter( ( t ) => t.categories?.includes( activeCategory ) );
	}, [ templates, activeCategory ] );

	if ( ! isOpen ) {
		return null;
	}

	/**
	 * Fetch predefined templates from API.
	 */
	const fetchPredefinedTemplates = async () => {
		setIsLoadingTemplates( true );
		try {
			const response = await window.wp.apiFetch( {
				path: '/wpinvoice/v1/predefined-templates',
			} );
			if ( response?.templates ) {
				setTemplates( response.templates );
				setCategories( response.categories || {} );
			}
		} catch ( err ) {
			console.error( 'Failed to fetch predefined templates:', err );
			if ( err?.data?.status === 503 ) {
				setError( __( 'Template server is temporarily unavailable. Please try again later.', 'rockythemes-invoice-builder-for-woocommerce' ) );
			} else {
				setError( __( 'Failed to load predefined templates.', 'rockythemes-invoice-builder-for-woocommerce' ) );
			}
		} finally {
			setIsLoadingTemplates( false );
		}
	};

	/**
	 * Handle file selection — accepts JSON or ZIP.
	 */
	const handleFileSelect = ( e ) => {
		const file = e.target.files[ 0 ];
		if ( ! file ) {
			return;
		}

		const isZip = file.name.endsWith( '.zip' ) || file.type === 'application/zip' || file.type === 'application/x-zip-compressed';
		const isJson = file.name.endsWith( '.json' ) || file.type === 'application/json';

		if ( ! isZip && ! isJson ) {
			setError( __( 'Please select a JSON or ZIP file.', 'rockythemes-invoice-builder-for-woocommerce' ) );
			return;
		}

		setSelectedFile( file );
		setError( '' );
		setImportData( null );

		if ( isZip ) {
			handleZipFile( file );
		} else {
			handleJsonFile( file );
		}
	};

	/**
	 * Handle JSON file reading.
	 *
	 * @param {File} file JSON file.
	 */
	const handleJsonFile = ( file ) => {
		const reader = new FileReader();
		reader.onload = ( event ) => {
			try {
				const data = JSON.parse( event.target.result );

				if ( ! data.template || ! data.template.name ) {
					setError( __( 'Invalid template file. Missing required data.', 'rockythemes-invoice-builder-for-woocommerce' ) );
					setImportData( null );
					return;
				}

				setImportData( data );
			} catch ( err ) {
				setError( __( 'Invalid JSON file. Please check the file format.', 'rockythemes-invoice-builder-for-woocommerce' ) );
				setImportData( null );
			}
		};
		reader.readAsText( file );
	};

	/**
	 * Handle ZIP file — extract JSON and upload images.
	 *
	 * @param {File} file ZIP file.
	 */
	const handleZipFile = async ( file ) => {
		try {
			const zip = await JSZip.loadAsync( file );

			// Find template.json inside ZIP.
			const jsonFile = zip.file( 'template.json' );
			if ( ! jsonFile ) {
				setError( __( 'Invalid ZIP file. Missing template.json.', 'rockythemes-invoice-builder-for-woocommerce' ) );
				return;
			}

			let jsonString = await jsonFile.async( 'string' );
			let data = JSON.parse( jsonString );

			if ( ! data.template || ! data.template.name ) {
				setError( __( 'Invalid template data inside ZIP. Missing required data.', 'rockythemes-invoice-builder-for-woocommerce' ) );
				return;
			}

			// Find images in ZIP.
			const imagesFolder = zip.folder( 'images' );
			const imageFiles = imagesFolder ? imagesFolder.file( /.*/ ) : [];

			if ( imageFiles.length > 0 ) {
				setError( '' );
				// Upload each image to WordPress media library.
				for ( const imgFile of imageFiles ) {
					const filename = imgFile.name.split( '/' ).pop();
					const blob = await imgFile.async( 'blob' );

					// Determine MIME type from extension.
					const ext = filename.split( '.' ).pop().toLowerCase();
					const mimeTypes = { png: 'image/png', jpg: 'image/jpeg', jpeg: 'image/jpeg', gif: 'image/gif', webp: 'image/webp', svg: 'image/svg+xml' };
					const mimeType = mimeTypes[ ext ] || 'application/octet-stream';
					const typedBlob = new Blob( [ blob ], { type: mimeType } );

					const formData = new FormData();
					formData.append( 'file', typedBlob, filename );

					try {
						const uploaded = await window.wp.apiFetch( {
							path: '/wp/v2/media',
							method: 'POST',
							body: formData,
						} );

						if ( uploaded?.source_url ) {
							// Replace the relative path with the new WordPress URL.
							const relativePath = 'images/' + filename;
							jsonString = jsonString.replaceAll( relativePath, uploaded.source_url );
						}
					} catch ( uploadErr ) {
						console.warn( `Failed to upload image: ${ filename }`, uploadErr );
					}
				}

				data = JSON.parse( jsonString );
			}

			setImportData( data );
		} catch ( err ) {
			console.error( 'ZIP processing failed:', err );
			setError( __( 'Failed to read ZIP file. Please check the file format.', 'rockythemes-invoice-builder-for-woocommerce' ) );
			setImportData( null );
		}
	};

	/**
	 * Handle local file import.
	 */
	const handleLocalImport = async () => {
		if ( ! importData ) {
			return;
		}

		setIsImporting( true );
		setError( '' );

		try {
			if ( importMode === 'new' ) {
				// Import as new template via API.
				const response = await window.wp.apiFetch( {
					path: '/wpinvoice/v1/templates/import',
					method: 'POST',
					data: importData,
				} );

				if ( response?.success && response?.template?.id ) {
					const choice = await dialog.decision( {
						title: __( 'Import Successful', 'rockythemes-invoice-builder-for-woocommerce' ),
						message: sprintf( __( 'Template "%s" imported successfully!', 'rockythemes-invoice-builder-for-woocommerce' ), response.template.name ),
						icon: 'success',
						buttons: [
							{ label: __( 'Stay Here', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'stay' },
							{ label: __( 'Open Template', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'open', primary: true },
						],
					} );

					if ( choice === 'open' ) {
						// Prefer the server-minted nonced URL; fall back to a plain
						// link (the editor then asks to be opened from the list).
						window.location.href = response.editor_url
							|| `${ window.wpinvoiceProEditor?.adminUrl }admin.php?page=wpinvoice-editor&template_id=${ response.template.id }`;
					} else {
						onClose();
					}
				}
			} else {
				await replaceCurrentTemplate( importData );
			}
		} catch ( err ) {
			console.error( 'Import failed:', err );
			setError( err.message || __( 'Failed to import template. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ) );
		} finally {
			setIsImporting( false );
		}
	};

	/**
	 * Handle predefined template import.
	 */
	const handlePredefinedImport = async () => {
		if ( ! selectedTemplate ) {
			return;
		}

		setIsImporting( true );
		setError( '' );

		try {
			if ( importMode === 'new' ) {
				// Import as new template server-side (shared pipeline with the
				// admin Templates page and the onboarding wizard).
				const importResponse = await window.wp.apiFetch( {
					path: `/wpinvoice/v1/predefined-templates/${ selectedTemplate.id }/import`,
					method: 'POST',
				} );

				if ( importResponse?.success && importResponse?.template?.id ) {
					const choice = await dialog.decision( {
						title: __( 'Import Successful', 'rockythemes-invoice-builder-for-woocommerce' ),
						message: sprintf( __( 'Template "%s" imported successfully!', 'rockythemes-invoice-builder-for-woocommerce' ), importResponse.template.name ),
						icon: 'success',
						buttons: [
							{ label: __( 'Stay Here', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'stay' },
							{ label: __( 'Open Template', 'rockythemes-invoice-builder-for-woocommerce' ), value: 'open', primary: true },
						],
					} );

					if ( choice === 'open' ) {
						// Prefer the server-minted nonced URL; fall back to a plain
						// link (the editor then asks to be opened from the list).
						window.location.href = importResponse.editor_url
							|| `${ window.wpinvoiceProEditor?.adminUrl }admin.php?page=wpinvoice-editor&template_id=${ importResponse.template.id }`;
					} else {
						onClose();
					}
				}
			} else {
				// Replace mode needs the raw design JSON client-side.
				const response = await window.wp.apiFetch( {
					path: `/wpinvoice/v1/predefined-templates/${ selectedTemplate.id }`,
				} );

				if ( ! response?.json?.template ) {
					throw new Error( __( 'Failed to load template data.', 'rockythemes-invoice-builder-for-woocommerce' ) );
				}

				await replaceCurrentTemplate( response.json );
			}
		} catch ( err ) {
			console.error( 'Import failed:', err );
			if ( err?.data?.status === 503 ) {
				setError( __( 'Template data is temporarily unavailable. Please check your internet connection and try again.', 'rockythemes-invoice-builder-for-woocommerce' ) );
			} else {
				setError( err.message || __( 'Failed to import template. Please try again.', 'rockythemes-invoice-builder-for-woocommerce' ) );
			}
		} finally {
			setIsImporting( false );
		}
	};

	/**
	 * Replace current template content.
	 */
	const replaceCurrentTemplate = async ( templateData ) => {
		const confirmed = await dialog.confirm( {
			title: __( 'Replace Template Content', 'rockythemes-invoice-builder-for-woocommerce' ),
			message: __( 'This will replace ALL content in the current template with the imported data.\n\nThis action cannot be undone. Are you sure?', 'rockythemes-invoice-builder-for-woocommerce' ),
			icon: 'warning',
			confirmText: __( 'Replace', 'rockythemes-invoice-builder-for-woocommerce' ),
			cancelText: __( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ),
		} );

		if ( ! confirmed ) {
			return;
		}

		// Organize elements by section.
		const elements = {
			header: [],
			content: [],
			footer: [],
		};

		( templateData.template.elements || [] ).forEach( ( el ) => {
			const section = el.section || 'content';
			if ( elements[ section ] ) {
				elements[ section ].push( {
					id: `imported-${ Date.now() }-${ Math.random().toString( 36 ).substr( 2, 9 ) }`,
					element_type: el.element_type,
					settings: el.settings || {},
				} );
			}
		} );

		// Load into current editor state.
		dispatch( loadTemplate( {
			...templateData.template,
			elements,
		} ) );

		await dialog.alert( {
			title: __( 'Content Imported', 'rockythemes-invoice-builder-for-woocommerce' ),
			message: __( 'Template content imported. Don\'t forget to save your changes!', 'rockythemes-invoice-builder-for-woocommerce' ),
			icon: 'success',
		} );
		onClose();
	};

	/**
	 * Handle browse click.
	 */
	const handleBrowse = () => {
		fileInputRef.current?.click();
	};

	/**
	 * Handle key down.
	 */
	const handleKeyDown = ( e ) => {
		if ( e.key === 'Escape' ) {
			if ( previewTemplate ) {
				setPreviewTemplate( null );
			} else {
				onClose();
			}
		}
	};

	/**
	 * Handle import button click.
	 */
	const handleImport = () => {
		if ( activeTab === 'local' ) {
			handleLocalImport();
		} else {
			handlePredefinedImport();
		}
	};

	/**
	 * Handle using template from preview.
	 */
	const handleUseFromPreview = () => {
		setSelectedTemplate( previewTemplate );
		setPreviewTemplate( null );
	};

	/**
	 * Navigate to previous/next template in preview.
	 *
	 * @param {number} direction -1 for previous, 1 for next.
	 */
	const navigatePreview = ( direction ) => {
		if ( ! previewTemplate ) {
			return;
		}
		const idx = filteredTemplates.findIndex( ( t ) => t.id === previewTemplate.id );
		if ( idx === -1 ) {
			return;
		}
		const newIdx = idx + direction;
		if ( newIdx >= 0 && newIdx < filteredTemplates.length ) {
			setPreviewTemplate( filteredTemplates[ newIdx ] );
		}
	};

	const modalContent = (
		<div className={ overlayClassName } onClick={ onClose } onKeyDown={ handleKeyDown }>
			<div
				className="wpinvoice-modal wpinvoice-import-modal wpinvoice-import-modal-tabbed"
				onClick={ ( e ) => e.stopPropagation() }
			>
				{ /* Preview View */ }
				{ previewTemplate && (
					<div className="wpinvoice-import-preview-view">
						<div className="wpinvoice-modal-header">
							<button
								type="button"
								className="wpinvoice-preview-back-btn"
								onClick={ () => setPreviewTemplate( null ) }
							>
								<span className="dashicons dashicons-arrow-left-alt"></span>
								{ __( 'Back', 'rockythemes-invoice-builder-for-woocommerce' ) }
							</button>
							<h2>{ previewTemplate.name }</h2>
							<div className="wpinvoice-preview-nav">
								<button
									type="button"
									className="wpinvoice-preview-nav-btn"
									onClick={ () => navigatePreview( -1 ) }
									disabled={ filteredTemplates.findIndex( ( t ) => t.id === previewTemplate.id ) <= 0 }
									title={ __( 'Previous template', 'rockythemes-invoice-builder-for-woocommerce' ) }
								>
									<span className="dashicons dashicons-arrow-left-alt2"></span>
								</button>
								<button
									type="button"
									className="wpinvoice-preview-nav-btn"
									onClick={ () => navigatePreview( 1 ) }
									disabled={ filteredTemplates.findIndex( ( t ) => t.id === previewTemplate.id ) >= filteredTemplates.length - 1 }
									title={ __( 'Next template', 'rockythemes-invoice-builder-for-woocommerce' ) }
								>
									<span className="dashicons dashicons-arrow-right-alt2"></span>
								</button>
							</div>
							<button
								type="button"
								className="wpinvoice-modal-close"
								onClick={ onClose }
							>
								<span className="dashicons dashicons-no-alt"></span>
							</button>
						</div>
						<div className="wpinvoice-import-preview-body">
							<img
								src={ previewTemplate.image_url }
								alt={ previewTemplate.name }
								className="wpinvoice-import-preview-img"
							/>
						</div>
						<div className="wpinvoice-modal-footer wpinvoice-import-preview-footer">
							<button
								type="button"
								className="button button-primary"
								onClick={ handleUseFromPreview }
							>
								{ __( 'Use This Template', 'rockythemes-invoice-builder-for-woocommerce' ) }
							</button>
						</div>
					</div>
				) }

				{ /* Main View */ }
				{ ! previewTemplate && (
					<>
						<div className="wpinvoice-modal-header">
							<h2>{ __( 'Import Template', 'rockythemes-invoice-builder-for-woocommerce' ) }</h2>
							<button
								type="button"
								className="wpinvoice-modal-close"
								onClick={ onClose }
							>
								<span className="dashicons dashicons-no-alt"></span>
							</button>
						</div>

						{ /* Tabs */ }
						<div className="wpinvoice-import-tabs">
							<button
								type="button"
								className={ `wpinvoice-import-tab ${ activeTab === 'local' ? 'active' : '' }` }
								onClick={ () => setActiveTab( 'local' ) }
							>
								<span className="dashicons dashicons-upload"></span>
								{ __( 'Local File', 'rockythemes-invoice-builder-for-woocommerce' ) }
							</button>
							<button
								type="button"
								className={ `wpinvoice-import-tab ${ activeTab === 'predefined' ? 'active' : '' }` }
								onClick={ () => setActiveTab( 'predefined' ) }
							>
								<span className="dashicons dashicons-grid-view"></span>
								{ __( 'Predefined Templates', 'rockythemes-invoice-builder-for-woocommerce' ) }
							</button>
						</div>

						<div className="wpinvoice-modal-content">
							{ /* Local File Tab */ }
							{ activeTab === 'local' && (
								<div className="wpinvoice-import-local-tab">
									<p className="wpinvoice-modal-description">
										{ __( 'Import a template from a JSON or ZIP file exported from WPInvoice.', 'rockythemes-invoice-builder-for-woocommerce' ) }
									</p>

									<div className="wpinvoice-import-dropzone">
										<input
											type="file"
											ref={ fileInputRef }
											accept=".json,.zip,application/json,application/zip"
											onChange={ handleFileSelect }
											style={ { display: 'none' } }
										/>
										<div className="wpinvoice-dropzone-content">
											<span className="dashicons dashicons-upload"></span>
											<p>
												{ selectedFile ? selectedFile.name : __( 'Select a JSON or ZIP file to import', 'rockythemes-invoice-builder-for-woocommerce' ) }
											</p>
											<button
												type="button"
												className="button"
												onClick={ handleBrowse }
											>
												{ __( 'Browse Files', 'rockythemes-invoice-builder-for-woocommerce' ) }
											</button>
										</div>
									</div>

									{ importData && (
										<div className="wpinvoice-import-preview-info">
											<h4>{ __( 'Template Preview', 'rockythemes-invoice-builder-for-woocommerce' ) }</h4>
											<ul>
												<li><strong>{ __( 'Name:', 'rockythemes-invoice-builder-for-woocommerce' ) }</strong> { importData.template.name }</li>
												<li><strong>{ __( 'Type:', 'rockythemes-invoice-builder-for-woocommerce' ) }</strong> { importData.template.type || 'invoice' }</li>
												<li><strong>{ __( 'Elements:', 'rockythemes-invoice-builder-for-woocommerce' ) }</strong> { importData.template.elements?.length || 0 }</li>
												{ importData.export_date && (
													<li><strong>{ __( 'Exported:', 'rockythemes-invoice-builder-for-woocommerce' ) }</strong> { importData.export_date }</li>
												) }
											</ul>
										</div>
									) }
								</div>
							) }

							{ /* Predefined Templates Tab */ }
							{ activeTab === 'predefined' && (
								<div className="wpinvoice-import-predefined-tab">
									{ isLoadingTemplates ? (
										<div className="wpinvoice-loading">
											<span className="spinner is-active"></span>
											{ __( 'Loading templates...', 'rockythemes-invoice-builder-for-woocommerce' ) }
										</div>
									) : (
										<>
											{ /* Category Filter */ }
											<div className="wpinvoice-category-filters">
												<button
													type="button"
													className={ `wpinvoice-category-pill ${ activeCategory === 'all' ? 'active' : '' }` }
													onClick={ () => setActiveCategory( 'all' ) }
												>
													{ __( 'All', 'rockythemes-invoice-builder-for-woocommerce' ) }
												</button>
												{ Object.entries( categories ).map( ( [ key, label ] ) => (
													<button
														key={ key }
														type="button"
														className={ `wpinvoice-category-pill ${ activeCategory === key ? 'active' : '' }` }
														onClick={ () => setActiveCategory( key ) }
													>
														{ label }
													</button>
												) ) }
											</div>

											{ /* Template Grid */ }
											<div className="wpinvoice-template-grid">
												{ filteredTemplates.map( ( template ) => {
													return (
														<div
															key={ template.id }
															className={ `wpinvoice-template-card ${ selectedTemplate?.id === template.id ? 'selected' : '' }` }
															onClick={ () => setSelectedTemplate( template ) }
														>
															<div className="wpinvoice-template-preview">
																{ template.image_url ? (
																	<img src={ template.image_url } alt={ template.name } />
																) : (
																	<span className="dashicons dashicons-media-document"></span>
																) }
																<button
																	type="button"
																	className="wpinvoice-template-preview-btn"
																	onClick={ ( e ) => {
																		e.stopPropagation();
																		setPreviewTemplate( template );
																	} }
																	title={ __( 'Preview', 'rockythemes-invoice-builder-for-woocommerce' ) }
																>
																	<span className="dashicons dashicons-search"></span>
																</button>
															</div>
															<span className="wpinvoice-template-name">{ template.name }</span>
														</div>
													);
												} ) }
											</div>
										</>
									) }
								</div>
							) }

						</div>

						{ /* Import Mode - pinned below the scrollable content so it is
						     always visible; shown when a file or template is selected */ }
						{ ( ( activeTab === 'local' && importData ) || ( activeTab === 'predefined' && selectedTemplate ) ) && (
							<div className="wpinvoice-import-mode">
								<h4>{ __( 'Import Mode', 'rockythemes-invoice-builder-for-woocommerce' ) }</h4>
								<label className="wpinvoice-radio-label">
									<input
										type="radio"
										name="import-mode"
										value="new"
										checked={ importMode === 'new' }
										onChange={ () => setImportMode( 'new' ) }
									/>
									<span>
										<strong>{ __( 'Import as New Template', 'rockythemes-invoice-builder-for-woocommerce' ) }</strong>
										<small>{ __( 'Creates a new template with the imported data', 'rockythemes-invoice-builder-for-woocommerce' ) }</small>
									</span>
								</label>
								<label className="wpinvoice-radio-label">
									<input
										type="radio"
										name="import-mode"
										value="replace"
										checked={ importMode === 'replace' }
										onChange={ () => setImportMode( 'replace' ) }
									/>
									<span>
										<strong>{ __( 'Replace Current Template', 'rockythemes-invoice-builder-for-woocommerce' ) }</strong>
										<small>{ __( 'Replaces the content of the current template (careful!)', 'rockythemes-invoice-builder-for-woocommerce' ) }</small>
									</span>
								</label>
							</div>
						) }

						{ error && (
							<div className="wpinvoice-modal-error">
								{ error }
							</div>
						) }

						<div className="wpinvoice-modal-footer">
							<button
								type="button"
								className="button"
								onClick={ onClose }
								disabled={ isImporting }
							>
								{ __( 'Cancel', 'rockythemes-invoice-builder-for-woocommerce' ) }
							</button>
							<button
								type="button"
								className="button button-primary"
								onClick={ handleImport }
								disabled={ isImporting || ( activeTab === 'local' ? ! importData : ! selectedTemplate ) }
							>
								{ isImporting ? (
									<>
										<span className="spinner is-active"></span>
										{ __( 'Importing...', 'rockythemes-invoice-builder-for-woocommerce' ) }
									</>
								) : (
									__( 'Import', 'rockythemes-invoice-builder-for-woocommerce' )
								) }
							</button>
						</div>
					</>
				) }
			</div>
		</div>
	);

	return createPortal( modalContent, document.body );
}
