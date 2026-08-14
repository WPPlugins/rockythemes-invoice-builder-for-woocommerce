/**
 * Variable Dropdown Component.
 *
 * Displays a dropdown list of available variables grouped by category.
 *
 * @package WPInvoicePro
 */

import { useState, useEffect, useRef } from '@wordpress/element';
import { getAvailableVariables } from '../utils/variables';

/**
 * VariableDropdown component.
 *
 * @param {Object}   props          Component props.
 * @param {Function} props.onSelect Callback when variable is selected.
 * @param {Function} props.onClose  Callback to close dropdown.
 * @return {JSX.Element} VariableDropdown component.
 */
export default function VariableDropdown( { onSelect, onClose } ) {
    const [ search, setSearch ] = useState( '' );
    const [ variables ] = useState( () => getAvailableVariables() );
    const dropdownRef = useRef( null );
    const searchRef = useRef( null );

    // Focus search input on mount.
    useEffect( () => {
        if ( searchRef.current ) {
            searchRef.current.focus();
        }
    }, [] );

    // Close on click outside.
    useEffect( () => {
        function handleClickOutside( event ) {
            if ( dropdownRef.current && ! dropdownRef.current.contains( event.target ) ) {
                onClose();
            }
        }

        document.addEventListener( 'mousedown', handleClickOutside );
        return () => {
            document.removeEventListener( 'mousedown', handleClickOutside );
        };
    }, [ onClose ] );

    // Close on Escape key.
    useEffect( () => {
        function handleKeyDown( event ) {
            if ( event.key === 'Escape' ) {
                onClose();
            }
        }

        document.addEventListener( 'keydown', handleKeyDown );
        return () => {
            document.removeEventListener( 'keydown', handleKeyDown );
        };
    }, [ onClose ] );

    /**
     * Handle variable selection.
     *
     * @param {string} variableKey Variable key like {order_id}.
     */
    function handleSelect( variableKey ) {
        onSelect( variableKey );
        onClose();
    }

    /**
     * Filter variables by search term.
     *
     * @param {Array}  vars   Variables array.
     * @param {string} term   Search term.
     * @return {Array} Filtered variables.
     */
    function filterVariables( vars, term ) {
        if ( ! term ) {
            return vars;
        }

        const lowerTerm = term.toLowerCase();
        return vars.filter(
            ( v ) =>
                v.key.toLowerCase().includes( lowerTerm ) ||
                v.label.toLowerCase().includes( lowerTerm )
        );
    }

    // Check if there are any results.
    const hasResults = Object.keys( variables ).some( ( category ) => {
        const filtered = filterVariables( variables[ category ].variables, search );
        return filtered.length > 0;
    } );

    return (
        <div className="wpinvoice-variable-dropdown" ref={ dropdownRef }>
            <div className="wpinvoice-variable-search">
                <input
                    ref={ searchRef }
                    type="text"
                    placeholder="Search variables..."
                    value={ search }
                    onChange={ ( e ) => setSearch( e.target.value ) }
                />
            </div>

            <div className="wpinvoice-variable-list">
                { ! hasResults && (
                    <div className="wpinvoice-variable-no-results">
                        No variables found
                    </div>
                ) }

                { Object.keys( variables ).map( ( categoryKey ) => {
                    const category = variables[ categoryKey ];
                    const filteredVars = filterVariables( category.variables, search );

                    if ( filteredVars.length === 0 ) {
                        return null;
                    }

                    return (
                        <div key={ categoryKey } className="wpinvoice-variable-group">
                            <div className="wpinvoice-variable-category">
                                { category.label }
                            </div>
                            { filteredVars.map( ( variable ) => (
                                <button
                                    key={ variable.key }
                                    type="button"
                                    className="wpinvoice-variable-item"
                                    onClick={ () => handleSelect( variable.key ) }
                                >
                                    <span className="variable-key">{ variable.key }</span>
                                    <span className="variable-label">{ variable.label }</span>
                                </button>
                            ) ) }
                        </div>
                    );
                } ) }
            </div>
        </div>
    );
}
