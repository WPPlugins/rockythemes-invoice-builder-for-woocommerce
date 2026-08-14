/**
 * Text Control with Variables Component.
 *
 * Enhanced text input that allows inserting variable placeholders.
 *
 * @package WPInvoicePro
 */

import { useState, useRef } from '@wordpress/element';
import VariableDropdown from './VariableDropdown';

/**
 * TextControlWithVariables component.
 *
 * @param {Object}   props           Component props.
 * @param {string}   props.label     Control label.
 * @param {string}   props.value     Current value.
 * @param {Function} props.onChange  Change handler.
 * @param {boolean}  props.multiline Whether to use textarea.
 * @return {JSX.Element} TextControlWithVariables component.
 */
export default function TextControlWithVariables( { label, value, onChange, multiline = false } ) {
    const [ isDropdownOpen, setIsDropdownOpen ] = useState( false );
    const inputRef = useRef( null );
    const cursorPositionRef = useRef( 0 );

    /**
     * Save cursor position before opening dropdown.
     */
    function handleOpenDropdown() {
        if ( inputRef.current ) {
            cursorPositionRef.current = inputRef.current.selectionStart || 0;
        }
        setIsDropdownOpen( true );
    }

    /**
     * Insert variable at cursor position.
     *
     * @param {string} variableKey Variable key like {order_id}.
     */
    function handleInsertVariable( variableKey ) {
        const currentValue = value || '';
        const cursorPos = cursorPositionRef.current;

        // Insert variable at cursor position.
        const newValue =
            currentValue.slice( 0, cursorPos ) +
            variableKey +
            currentValue.slice( cursorPos );

        onChange( newValue );

        // Focus input and set cursor after inserted variable.
        setTimeout( () => {
            if ( inputRef.current ) {
                inputRef.current.focus();
                const newCursorPos = cursorPos + variableKey.length;
                inputRef.current.setSelectionRange( newCursorPos, newCursorPos );
            }
        }, 0 );
    }

    /**
     * Handle input change.
     *
     * @param {Event} e Input event.
     */
    function handleChange( e ) {
        onChange( e.target.value );
    }

    /**
     * Track cursor position on input interaction.
     */
    function handleInputInteraction() {
        if ( inputRef.current ) {
            cursorPositionRef.current = inputRef.current.selectionStart || 0;
        }
    }

    const InputComponent = multiline ? 'textarea' : 'input';
    const inputProps = {
        ref: inputRef,
        value: value || '',
        onChange: handleChange,
        onClick: handleInputInteraction,
        onKeyUp: handleInputInteraction,
    };

    if ( ! multiline ) {
        inputProps.type = 'text';
    } else {
        inputProps.rows = 3;
    }

    return (
        <div className="wpinvoice-property-control">
            <div className="wpinvoice-property-control-header">
                <label>{ label }</label>
                <button
                    type="button"
                    className="wpinvoice-variable-insert-btn"
                    onClick={ handleOpenDropdown }
                    title="Insert variable"
                >
                    <span className="dashicons dashicons-shortcode"></span>
                </button>
            </div>
            <div className="wpinvoice-text-with-variable-btn">
                <InputComponent { ...inputProps } />
                { isDropdownOpen && (
                    <VariableDropdown
                        onSelect={ handleInsertVariable }
                        onClose={ () => setIsDropdownOpen( false ) }
                    />
                ) }
            </div>
        </div>
    );
}
