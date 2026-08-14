/**
 * Dialog Context for custom modal dialogs.
 *
 * Provides a context-based dialog system to replace native browser
 * alert() and confirm() with styled modal components.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { createContext, useContext, useState, useCallback, useMemo, useEffect } from '@wordpress/element';
import { createPortal } from '@wordpress/element';

/**
 * Dialog context.
 */
const DialogContext = createContext( null );

/**
 * Initial dialog state.
 */
const initialState = {
	isOpen: false,
	type: 'alert', // 'alert' | 'confirm' | 'decision'
	title: '',
	message: '',
	icon: null, // 'warning' | 'success' | 'error' | 'question'
	confirmText: 'OK',
	cancelText: 'Cancel',
	buttons: [], // For decision type: [{ label, value, primary }]
	resolve: null,
};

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
 * Icon mapping for dialog types.
 */
const ICON_MAP = {
	warning: 'dashicons-warning',
	success: 'dashicons-yes-alt',
	error: 'dashicons-dismiss',
	question: 'dashicons-editor-help',
};

/**
 * DialogModal component - renders the actual modal.
 *
 * @param {Object}   props            Component props.
 * @param {Object}   props.state      Dialog state.
 * @param {Function} props.hideDialog Function to hide dialog.
 * @return {JSX.Element|null} Dialog modal or null.
 */
function DialogModal( { state, hideDialog } ) {
	const { isOpen, type, title, message, icon, confirmText, cancelText, buttons } = state;

	// Get resolved theme for modal styling
	const resolvedTheme = useMemo( () => getResolvedTheme(), [ isOpen ] );
	const overlayClassName = `wpinvoice-modal-overlay wpinvoice-dialog-overlay${ resolvedTheme === 'light' ? ' theme-light' : '' }`;

	/**
	 * Handle key down events.
	 *
	 * @param {KeyboardEvent} e Keyboard event.
	 */
	const handleKeyDown = useCallback(
		( e ) => {
			if ( e.key === 'Escape' ) {
				hideDialog( type === 'alert' ? true : false );
			}
			if ( e.key === 'Enter' ) {
				hideDialog( true );
			}
		},
		[ hideDialog, type ]
	);

	// Add keyboard listener when open
	useEffect( () => {
		if ( isOpen ) {
			document.addEventListener( 'keydown', handleKeyDown );
			return () => document.removeEventListener( 'keydown', handleKeyDown );
		}
	}, [ isOpen, handleKeyDown ] );

	if ( ! isOpen ) {
		return null;
	}

	const iconClass = icon ? ICON_MAP[ icon ] : null;

	const modalContent = (
		<div
			className={ overlayClassName }
			onClick={ () => hideDialog( type === 'alert' ? true : false ) }
		>
			<div
				className="wpinvoice-modal wpinvoice-dialog-modal"
				onClick={ ( e ) => e.stopPropagation() }
				onKeyDown={ handleKeyDown }
				role="dialog"
				aria-modal="true"
				aria-labelledby="dialog-title"
			>
				<div className="wpinvoice-modal-header">
					<h2 id="dialog-title">
						{ iconClass && (
							<span className={ `dashicons ${ iconClass } wpinvoice-dialog-icon wpinvoice-dialog-icon--${ icon }` }></span>
						) }
						{ title }
					</h2>
					<button
						type="button"
						className="wpinvoice-modal-close"
						onClick={ () => hideDialog( type === 'alert' ? true : false ) }
					>
						<span className="dashicons dashicons-no-alt"></span>
					</button>
				</div>

				<div className="wpinvoice-modal-content">
					<p className="wpinvoice-dialog-message">{ message }</p>
				</div>

				<div className="wpinvoice-modal-footer">
					{ type === 'alert' && (
						<button
							type="button"
							className="button button-primary"
							onClick={ () => hideDialog( true ) }
							autoFocus
						>
							{ confirmText }
						</button>
					) }

					{ type === 'confirm' && (
						<>
							<button
								type="button"
								className="button"
								onClick={ () => hideDialog( false ) }
							>
								{ cancelText }
							</button>
							<button
								type="button"
								className="button button-primary"
								onClick={ () => hideDialog( true ) }
								autoFocus
							>
								{ confirmText }
							</button>
						</>
					) }

					{ type === 'decision' && buttons.map( ( btn, i ) => (
						<button
							key={ i }
							type="button"
							className={ `button${ btn.primary ? ' button-primary' : '' }` }
							onClick={ () => hideDialog( btn.value ) }
							autoFocus={ btn.primary }
						>
							{ btn.label }
						</button>
					) ) }
				</div>
			</div>
		</div>
	);

	return createPortal( modalContent, document.body );
}

/**
 * DialogProvider component.
 *
 * Wrap your app with this provider to enable dialog functionality.
 *
 * @param {Object}      props          Component props.
 * @param {JSX.Element} props.children Child components.
 * @return {JSX.Element} Provider component.
 */
export function DialogProvider( { children } ) {
	const [ state, setState ] = useState( initialState );

	/**
	 * Show a dialog.
	 *
	 * @param {Object} options Dialog options.
	 * @return {Promise} Promise that resolves with the dialog result.
	 */
	const showDialog = useCallback( ( options ) => {
		return new Promise( ( resolve ) => {
			setState( {
				...initialState,
				isOpen: true,
				...options,
				resolve,
			} );
		} );
	}, [] );

	/**
	 * Hide the dialog and resolve with result.
	 *
	 * @param {*} result The result to resolve with.
	 */
	const hideDialog = useCallback(
		( result ) => {
			if ( state.resolve ) {
				state.resolve( result );
			}
			setState( initialState );
		},
		[ state.resolve ]
	);

	const contextValue = useMemo(
		() => ( { state, showDialog, hideDialog } ),
		[ state, showDialog, hideDialog ]
	);

	return (
		<DialogContext.Provider value={ contextValue }>
			{ children }
			<DialogModal state={ state } hideDialog={ hideDialog } />
		</DialogContext.Provider>
	);
}

/**
 * useDialog hook.
 *
 * Provides methods to show alert, confirm, and decision dialogs.
 *
 * @return {Object} Dialog methods: alert, confirm, decision.
 */
export function useDialog() {
	const context = useContext( DialogContext );

	if ( ! context ) {
		throw new Error( 'useDialog must be used within a DialogProvider' );
	}

	const { showDialog } = context;

	return useMemo(
		() => ( {
			/**
			 * Show an alert dialog (OK button only).
			 *
			 * @param {Object} options       Dialog options.
			 * @param {string} options.title Dialog title.
			 * @param {string} options.message Dialog message.
			 * @param {string} options.icon  Icon type: 'warning', 'success', 'error', 'question'.
			 * @param {string} options.confirmText OK button text (default: 'OK').
			 * @return {Promise<true>} Resolves to true when dismissed.
			 */
			alert: ( options ) =>
				showDialog( {
					type: 'alert',
					confirmText: 'OK',
					...options,
				} ),

			/**
			 * Show a confirm dialog (Yes/No buttons).
			 *
			 * @param {Object} options           Dialog options.
			 * @param {string} options.title     Dialog title.
			 * @param {string} options.message   Dialog message.
			 * @param {string} options.icon      Icon type.
			 * @param {string} options.confirmText Yes button text (default: 'Yes').
			 * @param {string} options.cancelText  No button text (default: 'No').
			 * @return {Promise<boolean>} Resolves to true (confirmed) or false (cancelled).
			 */
			confirm: ( options ) =>
				showDialog( {
					type: 'confirm',
					confirmText: 'Yes',
					cancelText: 'No',
					...options,
				} ),

			/**
			 * Show a decision dialog (custom buttons).
			 *
			 * @param {Object}   options         Dialog options.
			 * @param {string}   options.title   Dialog title.
			 * @param {string}   options.message Dialog message.
			 * @param {string}   options.icon    Icon type.
			 * @param {Object[]} options.buttons Array of button configs.
			 * @param {string}   options.buttons[].label   Button label.
			 * @param {*}        options.buttons[].value   Value to return when clicked.
			 * @param {boolean}  options.buttons[].primary Whether this is the primary button.
			 * @return {Promise<*>} Resolves to the clicked button's value.
			 */
			decision: ( options ) =>
				showDialog( {
					type: 'decision',
					...options,
				} ),
		} ),
		[ showDialog ]
	);
}

export default DialogContext;
