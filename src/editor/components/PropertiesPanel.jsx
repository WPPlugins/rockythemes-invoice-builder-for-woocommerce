/**
 * Properties Panel component.
 *
 * Shows properties for the selected element.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useSelector, useDispatch } from 'react-redux';
import { HexColorPicker } from 'react-colorful';
import { useState, useEffect, useRef, useCallback, createContext, useContext } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import classnames from 'classnames';

import {
    updateElement,
    updateElementSilent,
    updateColumnElement,
    updateColumnElementSilent,
    updateColumnSettings,
    updateColumnSettingsSilent,
    updateTemplateSettings,
    updateTemplateSettingsSilent,
    commitToHistory,
    fetchOrders,
    fetchOrderForPreview,
    clearPreviewOrder,
} from '../store/templateSlice';
import { getElementDefinition, getElementLabel } from '../utils/elements';
import { normalizeElementWidth } from '../utils/styleHelpers';
import TextControlWithVariables from './TextControlWithVariables';
import SearchableFontSelect from './SearchableFontSelect';

/**
 * Context to manage which color picker is currently open.
 */
const ColorPickerContext = createContext( {
    openPickerId: null,
    setOpenPickerId: () => {},
} );

/**
 * Collapsible section component.
 *
 * @param {Object}      props              Component props.
 * @param {string}      props.title        Section title.
 * @param {string}      props.icon         Dashicon class name.
 * @param {boolean}     props.defaultOpen  Whether section is open by default.
 * @param {JSX.Element} props.children     Section content.
 * @return {JSX.Element} CollapsibleSection component.
 */
function CollapsibleSection( { title, icon, defaultOpen = false, children } ) {
    const [ isOpen, setIsOpen ] = useState( defaultOpen );

    return (
        <div className={ `wpinvoice-collapsible-section ${ isOpen ? 'is-open' : '' }` }>
            <button
                type="button"
                className="wpinvoice-collapsible-header"
                onClick={ () => setIsOpen( ! isOpen ) }
            >
                <span className="wpinvoice-collapsible-icon">
                    <span className={ `dashicons ${ icon }` }></span>
                </span>
                <span className="wpinvoice-collapsible-title">{ title }</span>
                <span className="wpinvoice-collapsible-toggle">
                    <span className={ `dashicons dashicons-arrow-${ isOpen ? 'up' : 'down' }-alt2` }></span>
                </span>
            </button>
            { isOpen && (
                <div className="wpinvoice-collapsible-content">
                    { children }
                </div>
            ) }
        </div>
    );
}

/**
 * Color picker control with debounced history.
 * Only commits to undo history when picker is closed, not during drag.
 *
 * @param {Object}   props                Component props.
 * @param {string}   props.label          Control label.
 * @param {string}   props.value          Current color value.
 * @param {Function} props.onChange       Change handler (for immediate visual update).
 * @param {Function} props.onChangeSilent Silent change handler (no history).
 * @param {Function} props.onCommit       Commit handler (saves to history).
 * @param {string}   props.id             Unique identifier for this picker.
 * @return {JSX.Element} ColorControl component.
 */
function ColorControl( { label, value, onChange, onChangeSilent, onCommit, id } ) {
    const { openPickerId, setOpenPickerId } = useContext( ColorPickerContext );
    const isOpen = openPickerId === id;
    const popoverRef = useRef( null );
    const buttonRef = useRef( null );
    const initialValueRef = useRef( null );
    const hasChangedRef = useRef( false );
    const hasValue = value && value !== '';

    // Store initial value when picker opens
    useEffect( () => {
        if ( isOpen ) {
            initialValueRef.current = value;
            hasChangedRef.current = false;
        }
    }, [ isOpen ] );

    // Handle clicking outside to close
    useEffect( () => {
        if ( ! isOpen ) return;

        const handleClickOutside = ( event ) => {
            if (
                popoverRef.current &&
                ! popoverRef.current.contains( event.target ) &&
                buttonRef.current &&
                ! buttonRef.current.contains( event.target )
            ) {
                // Commit to history if value changed during interaction
                if ( hasChangedRef.current && onCommit ) {
                    onCommit();
                }
                setOpenPickerId( null );
            }
        };

        document.addEventListener( 'mousedown', handleClickOutside );
        return () => document.removeEventListener( 'mousedown', handleClickOutside );
    }, [ isOpen, setOpenPickerId, onCommit ] );

    const handleToggle = () => {
        if ( isOpen ) {
            // Closing - commit if changed
            if ( hasChangedRef.current && onCommit ) {
                onCommit();
            }
        }
        setOpenPickerId( isOpen ? null : id );
    };

    // Handle color picker drag - use silent update
    const handlePickerChange = ( newColor ) => {
        hasChangedRef.current = true;
        if ( onChangeSilent ) {
            onChangeSilent( newColor );
        } else {
            onChange( newColor );
        }
    };

    // Handle text input - commit immediately (user typed a value)
    const handleInputChange = ( e ) => {
        onChange( e.target.value );
    };

    const swatchClasses = classnames( 'wpinvoice-color-swatch', {
        'no-color': ! hasValue,
    } );

    return (
        <div className="wpinvoice-property-control wpinvoice-color-control">
            <label>{ label }</label>
            <div className="wpinvoice-color-input">
                <button
                    ref={ buttonRef }
                    type="button"
                    className={ swatchClasses }
                    style={ hasValue ? { backgroundColor: value } : undefined }
                    onClick={ handleToggle }
                />
                <input
                    type="text"
                    value={ value || '' }
                    onChange={ handleInputChange }
                    placeholder="#000000"
                />
            </div>
            { isOpen && (
                <div className="wpinvoice-color-popover" ref={ popoverRef }>
                    <HexColorPicker
                        color={ value || '#cccccc' }
                        onChange={ handlePickerChange }
                    />
                </div>
            ) }
        </div>
    );
}

/**
 * Text input control.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.label    Control label.
 * @param {string}   props.value    Current value.
 * @param {Function} props.onChange Change handler.
 * @param {string}   props.type     Input type.
 * @return {JSX.Element} TextControl component.
 */
function TextControl( { label, value, onChange, type = 'text' } ) {
    return (
        <div className="wpinvoice-property-control">
            <label>{ label }</label>
            <input
                type={ type }
                value={ value || '' }
                onChange={ ( e ) => onChange( e.target.value ) }
            />
        </div>
    );
}

/**
 * Select control.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.label    Control label.
 * @param {string}   props.value    Current value.
 * @param {Object[]} props.options  Select options.
 * @param {Function} props.onChange Change handler.
 * @return {JSX.Element} SelectControl component.
 */
function SelectControl( { label, value, options, onChange } ) {
    return (
        <div className="wpinvoice-property-control">
            <label>{ label }</label>
            <select value={ value || '' } onChange={ ( e ) => onChange( e.target.value ) }>
                { options.map( ( option ) => (
                    <option key={ option.value } value={ option.value }>
                        { option.label }
                    </option>
                ) ) }
            </select>
        </div>
    );
}

/**
 * Range slider control component.
 */
function RangeControl( { label, value, onChange, min = 0, max = 100, unit = '%' } ) {
    return (
        <div className="wpinvoice-property-control">
            <label>{ label }</label>
            <div className="wpinvoice-range-control">
                <input
                    type="range"
                    value={ value ?? min }
                    min={ min }
                    max={ max }
                    onChange={ ( e ) => onChange( parseInt( e.target.value, 10 ) ) }
                />
                <span className="range-value">{ value ?? min }{ unit }</span>
            </div>
        </div>
    );
}

/**
 * Checkbox control.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.label    Control label.
 * @param {boolean}  props.checked  Current value.
 * @param {Function} props.onChange Change handler.
 * @return {JSX.Element} CheckboxControl component.
 */
function CheckboxControl( { label, checked, onChange } ) {
    return (
        <div className="wpinvoice-property-control wpinvoice-checkbox-control">
            <label>
                <input
                    type="checkbox"
                    checked={ checked || false }
                    onChange={ ( e ) => onChange( e.target.checked ) }
                />
                { label }
            </label>
        </div>
    );
}

/**
 * System-safe font families for PDF compatibility.
 */
const FONT_FAMILIES = [
    { value: '', label: __( 'Default (inherit)', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'Arial, sans-serif', label: 'Arial' },
    { value: 'Helvetica, sans-serif', label: 'Helvetica' },
    { value: 'Georgia, serif', label: 'Georgia' },
    { value: 'Times New Roman, serif', label: 'Times New Roman' },
    { value: 'Courier New, monospace', label: 'Courier New' },
    { value: 'Verdana, sans-serif', label: 'Verdana' },
    { value: 'Trebuchet MS, sans-serif', label: 'Trebuchet MS' },
    { value: 'Tahoma, sans-serif', label: 'Tahoma' },
    { value: 'Palatino, serif', label: 'Palatino' },
    { value: 'Garamond, serif', label: 'Garamond' },
];

/**
 * Font weight options.
 */
const FONT_WEIGHTS = [
    { value: '', label: __( 'Default (inherit)', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: '300', label: __( 'Light (300)', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'normal', label: __( 'Normal (400)', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: '500', label: __( 'Medium (500)', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: '600', label: __( 'Semi Bold (600)', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'bold', label: __( 'Bold (700)', 'rockythemes-invoice-builder-for-woocommerce' ) },
];

/**
 * Font style options.
 */
const FONT_STYLES = [
    { value: '', label: __( 'Default (inherit)', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'normal', label: __( 'Normal', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'italic', label: __( 'Italic', 'rockythemes-invoice-builder-for-woocommerce' ) },
];

const TEXT_TRANSFORMS = [
    { value: '', label: __( 'None', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'uppercase', label: __( 'UPPERCASE', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'lowercase', label: __( 'lowercase', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'capitalize', label: __( 'Capitalize', 'rockythemes-invoice-builder-for-woocommerce' ) },
];

/**
 * Typography control component.
 * Groups Font Family, Font Size, Font Line Height and Font Weight with "Default (inherit)" options.
 *
 * @param {Object}   props                   Component props.
 * @param {string}   props.fontFamily        Current font family value.
 * @param {number}   props.fontSize          Current font size value.
 * @param {number}   props.fontLineHeight    Current font line height value.
 * @param {string}   props.fontWeight        Current font weight value.
 * @param {Function} props.onFontFamilyChange Font family change handler.
 * @param {Function} props.onFontSizeChange   Font size change handler.
 * @param {Function} props.onFontWeightChange Font weight change handler.
 * @param {boolean}  props.showFontFamily    Show font family control.
 * @param {boolean}  props.showFontSize      Show font size control.
 * @param {boolean}  props.showFontWeight    Show font weight control.
 * @return {JSX.Element} TypographyControl component.
 */
function TypographyControl( {
    fontFamily,
    fontSize,
    fontLineHeight,
    fontWeight,
    fontStyle,
    textTransform,
    letterSpacing,
    onFontFamilyChange,
    onFontLineHeightChange,
    onFontSizeChange,
    onFontWeightChange,
    onFontStyleChange,
    onTextTransformChange,
    onLetterSpacingChange,
    showFontFamily = true,
    showFontSize = true,
    showFontLineHeight = true,
    showFontWeight = true,
    showFontStyle = true,
    showTextTransform = false,
    showLetterSpacing = false,
} ) {
    return (
        <div className="wpinvoice-typography-control">
            <div className="wpinvoice-typography-header">
                <span>{ __( 'Typography', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
            </div>
            <div className="wpinvoice-typography-fields">
                { showFontFamily && (
                    <div className="wpinvoice-property-control">
                        <label>{ __( 'Font Family', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                        <SearchableFontSelect
                            value={ fontFamily || '' }
                            onChange={ onFontFamilyChange }
                        />
                    </div>
                ) }
                { showFontSize && (
                    <div className="wpinvoice-property-control wpinvoice-font-size-control">
                        <label>{ __( 'Font Size', 'rockythemes-invoice-builder-for-woocommerce' ) } (<span className="unit">px</span>)</label>
                        <div className="wpinvoice-font-size-input">
                            <input
                                type="number"
                                value={ fontSize || '' }
                                onChange={ ( e ) => onFontSizeChange( e.target.value ? parseInt( e.target.value, 10 ) : '' ) }
                                placeholder="Default"
                                min="8"
                                max="72"
                            />
                        </div>
                    </div>
                ) }
                { showFontLineHeight && (
                    <div className="wpinvoice-property-control wpinvoice-font-line-height-control">
                        <label>{ __( 'Line Height', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                        <div className="wpinvoice-font-line-height-input">
                            <input
                                type="number"
                                value={ fontLineHeight || '' }
                                onChange={ ( e ) => onFontLineHeightChange( e.target.value ? parseFloat( e.target.value ) : '' ) }
                                placeholder="Default"
                                min="0.5"
                                max="5"
                                step="0.1"
                            />
                        </div>
                    </div>
                ) }
                { showFontWeight && (
                    <div className="wpinvoice-property-control">
                        <label>{ __( 'Font Weight', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                        <select
                            value={ fontWeight || '' }
                            onChange={ ( e ) => onFontWeightChange( e.target.value ) }
                        >
                            { FONT_WEIGHTS.map( ( weight ) => (
                                <option key={ weight.value } value={ weight.value }>
                                    { weight.label }
                                </option>
                            ) ) }
                        </select>
                    </div>
                ) }
                { showFontStyle && (
                    <div className="wpinvoice-property-control">
                        <label>{ __( 'Font Style', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                        <select
                            value={ fontStyle || '' }
                            onChange={ ( e ) => onFontStyleChange( e.target.value ) }
                        >
                            { FONT_STYLES.map( ( style ) => (
                                <option key={ style.value } value={ style.value }>
                                    { style.label }
                                </option>
                            ) ) }
                        </select>
                    </div>
                ) }
                { showTextTransform && (
                    <div className="wpinvoice-property-control">
                        <label>{ __( 'Text Transform', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                        <select
                            value={ textTransform || '' }
                            onChange={ ( e ) => onTextTransformChange( e.target.value ) }
                        >
                            { TEXT_TRANSFORMS.map( ( t ) => (
                                <option key={ t.value } value={ t.value }>
                                    { t.label }
                                </option>
                            ) ) }
                        </select>
                    </div>
                ) }
                { showLetterSpacing && (
                    <div className="wpinvoice-property-control wpinvoice-font-size-control">
                        <label>{ __( 'Letter Spacing', 'rockythemes-invoice-builder-for-woocommerce' ) } (<span className="unit">px</span>)</label>
                        <div className="wpinvoice-font-size-input">
                            <input
                                type="number"
                                value={ letterSpacing ?? '' }
                                onChange={ ( e ) => onLetterSpacingChange( e.target.value !== '' ? parseFloat( e.target.value ) : '' ) }
                                placeholder="0"
                                min="-5"
                                max="20"
                                step="0.5"
                            />
                        </div>
                    </div>
                ) }
            </div>
        </div>
    );
}

/**
 * Font family control (standalone - for Document Settings).
 *
 * @param {Object}   props              Component props.
 * @param {string}   props.label        Control label.
 * @param {string}   props.value        Current value.
 * @param {Function} props.onChange     Change handler.
 * @param {boolean}  props.showDefault  Show default option.
 * @return {JSX.Element} FontFamilyControl component.
 */
function FontFamilyControl( { label = __( 'Font Family', 'rockythemes-invoice-builder-for-woocommerce' ), value, onChange, showDefault = true } ) {
    const options = showDefault ? FONT_FAMILIES : FONT_FAMILIES.filter( f => f.value !== '' );

    return (
        <div className="wpinvoice-property-control">
            <label>{ label }</label>
            <select
                value={ value || '' }
                onChange={ ( e ) => onChange( e.target.value ) }
                style={ { fontFamily: value || 'inherit' } }
            >
                { options.map( ( font ) => (
                    <option key={ font.value } value={ font.value } style={ { fontFamily: font.value || 'inherit' } }>
                        { font.label }
                    </option>
                ) ) }
            </select>
        </div>
    );
}

/**
 * Spacing control for margins and padding.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.label    Control label.
 * @param {Object}   props.value    Current spacing values { top, right, bottom, left }.
 * @param {Function} props.onChange Change handler.
 * @return {JSX.Element} SpacingControl component.
 */
function SpacingControl( { label, value, onChange } ) {
    const spacing = value || { top: 0, right: 0, bottom: 0, left: 0 };

    const handleChange = ( side, val ) => {
        onChange( {
            ...spacing,
            [ side ]: parseInt( val, 10 ) || 0,
        } );
    };

    return (
        <div className="wpinvoice-property-control wpinvoice-spacing-control">
            <label>{ label }</label>
            <div className="wpinvoice-spacing-inputs">
                <div className="wpinvoice-spacing-row">
                    <div className="wpinvoice-spacing-input">
                        <span className="spacing-label">{ __( 'Top', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                        <input
                            type="number"
                            value={ spacing.top }
                            onChange={ ( e ) => handleChange( 'top', e.target.value ) }
                        />
                    </div>
                </div>
                <div className="wpinvoice-spacing-row">
                    <div className="wpinvoice-spacing-input">
                        <span className="spacing-label">{ __( 'Left', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                        <input
                            type="number"
                            value={ spacing.left }
                            onChange={ ( e ) => handleChange( 'left', e.target.value ) }
                        />
                    </div>
                    <div className="wpinvoice-spacing-input">
                        <span className="spacing-label">{ __( 'Right', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                        <input
                            type="number"
                            value={ spacing.right }
                            onChange={ ( e ) => handleChange( 'right', e.target.value ) }
                        />
                    </div>
                </div>
                <div className="wpinvoice-spacing-row">
                    <div className="wpinvoice-spacing-input">
                        <span className="spacing-label">{ __( 'Bottom', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                        <input
                            type="number"
                            value={ spacing.bottom }
                            onChange={ ( e ) => handleChange( 'bottom', e.target.value ) }
                        />
                    </div>
                </div>
            </div>
        </div>
    );
}

/**
 * Border style options shared by all BorderControl instances.
 */
const BORDER_STYLES = [
    { value: 'solid', label: __( 'Solid', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'dashed', label: __( 'Dashed', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'dotted', label: __( 'Dotted', 'rockythemes-invoice-builder-for-woocommerce' ) },
    { value: 'double', label: __( 'Double', 'rockythemes-invoice-builder-for-woocommerce' ) },
];

/**
 * Universal, reusable border control: per-side width + shared style, color and
 * radius. Built from existing primitives. Drives a set of settings keys derived
 * from `prefix`:
 *   prefix ''        -> borderWidth / borderStyle / borderColor / borderRadius
 *   prefix 'heading' -> headingBorderWidth / headingBorderStyle / ...
 *   prefix 'table'   -> tableBorderWidth / ...
 *
 * To reuse on any element/column: pass the settings object, a setter
 * `onChange(key, value)` (updateSetting / updateColSetting) and a color-props
 * factory `colorProps(key)` (getColorProps / getColColorProps). Contains no
 * CollapsibleSection so each caller decides its own wrapping. Each side's width
 * value IS its border width in px; 0/empty means no border on that side.
 *
 * @param {Object} props Component props.
 * @return {JSX.Element} BorderControl component.
 */
function BorderControl( { settings = {}, prefix = '', onChange, colorProps, colorId } ) {
    const key = ( name ) => ( prefix ? `${ prefix }Border${ name }` : `border${ name }` );

    return (
        <>
            <SpacingControl
                label={ __( 'Border Width (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                value={ settings[ key( 'Width' ) ] || { top: 0, right: 0, bottom: 0, left: 0 } }
                onChange={ ( v ) => onChange( key( 'Width' ), v ) }
            />
            <SelectControl
                label={ __( 'Border Style', 'rockythemes-invoice-builder-for-woocommerce' ) }
                value={ settings[ key( 'Style' ) ] || 'solid' }
                options={ BORDER_STYLES }
                onChange={ ( v ) => onChange( key( 'Style' ), v ) }
            />
            <ColorControl
                id={ colorId }
                label={ __( 'Border Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                value={ settings[ key( 'Color' ) ] }
                { ...colorProps( key( 'Color' ) ) }
            />
            <TextControl
                label={ __( 'Border Radius (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                type="number"
                value={ settings[ key( 'Radius' ) ] ?? 0 }
                onChange={ ( v ) => onChange( key( 'Radius' ), parseInt( v, 10 ) || 0 ) }
            />
        </>
    );
}

/**
 * Date picker control.
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.label    Control label.
 * @param {string}   props.value    Current date value (YYYY-MM-DD).
 * @param {Function} props.onChange Change handler.
 * @return {JSX.Element} DatePickerControl component.
 */
function DatePickerControl( { label, value, onChange } ) {
    const handleTodayClick = () => {
        const today = new Date().toISOString().split( 'T' )[ 0 ];
        onChange( today );
    };

    return (
        <div className="wpinvoice-property-control wpinvoice-date-picker-control">
            <label>{ label }</label>
            <div className="wpinvoice-date-picker-wrapper">
                <input
                    type="date"
                    value={ value || '' }
                    onChange={ ( e ) => onChange( e.target.value ) }
                />
                <button
                    type="button"
                    className="wpinvoice-date-today-btn"
                    onClick={ handleTodayClick }
                    title={ __( 'Set to today', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    { __( 'Today', 'rockythemes-invoice-builder-for-woocommerce' ) }
                </button>
            </div>
        </div>
    );
}

/**
 * Alignment control.
 *
 * @param {Object}   props             Component props.
 * @param {string}   props.label       Control label.
 * @param {string}   props.value       Current value.
 * @param {Function} props.onChange    Change handler.
 * @param {boolean}  props.showJustify Whether to show Justify option.
 * @return {JSX.Element} AlignmentControl component.
 */
function AlignmentControl( { label, value, onChange, showJustify = false } ) {
    return (
        <div className="wpinvoice-property-control wpinvoice-alignment-control">
            <label>{ label }</label>
            <div className="wpinvoice-alignment-buttons">
                <button
                    type="button"
                    className={ value === 'left' ? 'active' : '' }
                    onClick={ () => onChange( 'left' ) }
                    title={ __( 'Align Left', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-editor-alignleft"></span>
                </button>
                <button
                    type="button"
                    className={ value === 'center' ? 'active' : '' }
                    onClick={ () => onChange( 'center' ) }
                    title={ __( 'Align Center', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-editor-aligncenter"></span>
                </button>
                <button
                    type="button"
                    className={ value === 'right' ? 'active' : '' }
                    onClick={ () => onChange( 'right' ) }
                    title={ __( 'Align Right', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-editor-alignright"></span>
                </button>
                { showJustify && (
                    <>
                        <button
                            type="button"
                            className={ value === 'justify' ? 'active' : '' }
                            onClick={ () => onChange( 'justify' ) }
                            title={ __( 'Justify', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        >
                            <span className="dashicons dashicons-editor-justify"></span>
                        </button>
                        <button
                            type="button"
                            className={ value === 'justify-full' ? 'active' : '' }
                            onClick={ () => onChange( 'justify-full' ) }
                            title={ __( 'Justify Full', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        >
                            <span className="dashicons dashicons-align-full-width"></span>
                        </button>
                    </>
                ) }
            </div>
        </div>
    );
}

/**
 * Slider with synchronized numeric input control.
 * Supports debounced history - only commits when slider drag ends.
 *
 * @param {Object}   props                Component props.
 * @param {string}   props.label          Control label.
 * @param {number}   props.value          Current value.
 * @param {number}   props.min            Minimum value.
 * @param {number}   props.max            Maximum value.
 * @param {string}   props.unit           Unit suffix (px, %, °).
 * @param {Function} props.onChange       Change handler (commits to history).
 * @param {Function} props.onChangeSilent Silent change handler (no history).
 * @param {Function} props.onCommit       Commit handler (saves to history).
 * @return {JSX.Element} SliderWithInput component.
 */
function SliderWithInput( { label, value, min, max, unit = '', onChange, onChangeSilent, onCommit } ) {
    const currentValue = value ?? min;
    const isDraggingRef = useRef( false );
    const hasChangedRef = useRef( false );

    // Handle slider drag - use silent update
    const handleSliderChange = ( e ) => {
        const newValue = parseInt( e.target.value, 10 );
        hasChangedRef.current = true;
        if ( onChangeSilent ) {
            onChangeSilent( newValue );
        } else {
            onChange( newValue );
        }
    };

    // Handle mouse/touch down on slider
    const handleSliderStart = () => {
        isDraggingRef.current = true;
        hasChangedRef.current = false;
    };

    // Handle mouse/touch up on slider
    const handleSliderEnd = () => {
        if ( isDraggingRef.current && hasChangedRef.current ) {
            if ( onCommit ) {
                onCommit();
            }
        }
        isDraggingRef.current = false;
        hasChangedRef.current = false;
    };

    // Handle number input change - commit immediately
    const handleInputChange = ( e ) => {
        const newValue = parseInt( e.target.value, 10 );
        if ( ! isNaN( newValue ) ) {
            onChange( Math.min( max, Math.max( min, newValue ) ) );
        }
    };

    return (
        <div className="wpinvoice-property-control">
            { label && <label>{ label }</label> }
            <div className="wpinvoice-slider-with-input">
                <input
                    type="range"
                    min={ min }
                    max={ max }
                    value={ currentValue }
                    onChange={ handleSliderChange }
                    onMouseDown={ handleSliderStart }
                    onMouseUp={ handleSliderEnd }
                    onTouchStart={ handleSliderStart }
                    onTouchEnd={ handleSliderEnd }
                />
                <div className="wpinvoice-slider-input-wrapper">
                    <input
                        type="number"
                        min={ min }
                        max={ max }
                        value={ currentValue }
                        onChange={ handleInputChange }
                    />
                    { unit && <span className="wpinvoice-slider-unit">{ unit }</span> }
                </div>
            </div>
        </div>
    );
}

/**
 * Fixed Width control (slider for label-value elements).
 * Applies to Value when innerAlignment is 'right', or Label when 'left'.
 *
 * @param {Object}   props                Component props.
 * @param {number}   props.value          Current value (60-200).
 * @param {Function} props.onChange       Change handler.
 * @param {Function} props.onChangeSilent Silent change handler.
 * @param {Function} props.onCommit       Commit handler.
 * @param {string}   props.innerAlignment Current inner alignment ('left' or 'right').
 * @return {JSX.Element} FixedWidthControl component.
 */
function FixedWidthControl( { value, onChange, onChangeSilent, onCommit, innerAlignment } ) {
    const currentValue = value || 100;
    const targetLabel = innerAlignment === 'left' ? __( 'Label Width', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Value Width', 'rockythemes-invoice-builder-for-woocommerce' );
    return (
        <SliderWithInput
            label={ targetLabel }
            value={ currentValue }
            min={ 60 }
            max={ 200 }
            unit="px"
            onChange={ onChange }
            onChangeSilent={ onChangeSilent }
            onCommit={ onCommit }
        />
    );
}

/**
 * Inner Alignment control (for justify mode - left or right).
 *
 * @param {Object}   props          Component props.
 * @param {string}   props.value    Current value ('left' or 'right').
 * @param {Function} props.onChange Change handler.
 * @return {JSX.Element} InnerAlignmentControl component.
 */
function InnerAlignmentControl( { value, onChange } ) {
    const currentValue = value || 'right';
    return (
        <div className="wpinvoice-property-control wpinvoice-alignment-control wpinvoice-inner-alignment-control">
            <label>{ __( 'Inner Alignment', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
            <div className="wpinvoice-alignment-buttons">
                <button
                    type="button"
                    className={ currentValue === 'left' ? 'active' : '' }
                    onClick={ () => onChange( 'left' ) }
                    title={ __( 'Left', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-editor-alignleft"></span>
                </button>
                <button
                    type="button"
                    className={ currentValue === 'right' ? 'active' : '' }
                    onClick={ () => onChange( 'right' ) }
                    title={ __( 'Right', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <span className="dashicons dashicons-editor-alignright"></span>
                </button>
            </div>
        </div>
    );
}

/**
 * Column count control.
 *
 * @param {Object}   props          Component props.
 * @param {number}   props.value    Current column count.
 * @param {Function} props.onChange Change handler.
 * @return {JSX.Element} ColumnCountControl component.
 */
function ColumnCountControl( { value, onChange } ) {
    return (
        <div className="wpinvoice-property-control wpinvoice-column-count-control">
            <label>{ __( 'Column Layout', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
            <div className="wpinvoice-column-count-buttons">
                <button
                    type="button"
                    className={ value === 1 ? 'active' : '' }
                    onClick={ () => onChange( 1 ) }
                    title={ __( '1 Column', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <div className="column-preview">
                        <span></span>
                    </div>
                    <span className="column-label">{ __( '1 Col', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                </button>
                <button
                    type="button"
                    className={ value === 2 ? 'active' : '' }
                    onClick={ () => onChange( 2 ) }
                    title={ __( '2 Columns', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <div className="column-preview">
                        <span></span>
                        <span></span>
                    </div>
                    <span className="column-label">{ __( '2 Col', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                </button>
                <button
                    type="button"
                    className={ value === 3 ? 'active' : '' }
                    onClick={ () => onChange( 3 ) }
                    title={ __( '3 Columns', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <div className="column-preview">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <span className="column-label">{ __( '3 Col', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                </button>
                <button
                    type="button"
                    className={ value === 4 ? 'active' : '' }
                    onClick={ () => onChange( 4 ) }
                    title={ __( '4 Columns', 'rockythemes-invoice-builder-for-woocommerce' ) }
                >
                    <div className="column-preview">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <span className="column-label">{ __( '4 Col', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                </button>
            </div>
        </div>
    );
}

/**
 * Column widths control with debounced history.
 *
 * @param {Object}   props                Component props.
 * @param {number}   props.columnCount    Number of columns.
 * @param {number[]} props.widths         Current width values.
 * @param {Function} props.onChange       Change handler (commits to history).
 * @param {Function} props.onChangeSilent Silent change handler (no history).
 * @param {Function} props.onCommit       Commit handler (saves to history).
 * @return {JSX.Element} ColumnWidthsControl component.
 */
function ColumnWidthsControl( { columnCount, widths, onChange, onChangeSilent, onCommit } ) {
    const isDraggingRef = useRef( false );
    const hasChangedRef = useRef( false );

    /**
     * Calculate new widths for a column change.
     *
     * @param {number} index Column index.
     * @param {number} value New width value.
     * @return {number[]} New normalized widths.
     */
    const calculateWidths = ( index, value ) => {
        const newWidths = [ ...widths ];
        const oldValue = newWidths[ index ];
        const diff = value - oldValue;

        // Adjust other columns proportionally
        newWidths[ index ] = value;

        // Distribute the difference to other columns
        const otherIndices = newWidths
            .map( ( _, i ) => i )
            .filter( ( i ) => i !== index );

        const adjustment = diff / otherIndices.length;
        otherIndices.forEach( ( i ) => {
            newWidths[ i ] = Math.max( 10, newWidths[ i ] - adjustment );
        } );

        // Normalize to ensure total is 100
        const total = newWidths.reduce( ( sum, w ) => sum + w, 0 );
        const normalized = newWidths.map( ( w ) => ( w / total ) * 100 );

        return normalized.map( ( w ) => Math.round( w * 100 ) / 100 );
    };

    /**
     * Handle width change for a column (during slider drag - silent).
     */
    const handleSliderChange = ( index, value ) => {
        hasChangedRef.current = true;
        const newWidths = calculateWidths( index, value );
        if ( onChangeSilent ) {
            onChangeSilent( newWidths );
        } else {
            onChange( newWidths );
        }
    };

    /**
     * Handle number input change (commits immediately).
     */
    const handleInputChange = ( index, value ) => {
        const newWidths = calculateWidths( index, value );
        onChange( newWidths );
    };

    const handleSliderStart = () => {
        isDraggingRef.current = true;
        hasChangedRef.current = false;
    };

    const handleSliderEnd = () => {
        if ( isDraggingRef.current && hasChangedRef.current && onCommit ) {
            onCommit();
        }
        isDraggingRef.current = false;
        hasChangedRef.current = false;
    };

    /**
     * Apply a preset layout.
     *
     * @param {number[]} preset Preset widths.
     */
    const applyPreset = ( preset ) => {
        onChange( preset );
    };

    const presetMap = {
        1: [
            { label: '100%', widths: [ 100 ] },
        ],
        2: [
            { label: '50 / 50', widths: [ 50, 50 ] },
            { label: '33 / 66', widths: [ 33.33, 66.67 ] },
            { label: '66 / 33', widths: [ 66.67, 33.33 ] },
            { label: '25 / 75', widths: [ 25, 75 ] },
            { label: '75 / 25', widths: [ 75, 25 ] },
        ],
        3: [
            { label: __( 'Equal', 'rockythemes-invoice-builder-for-woocommerce' ), widths: [ 33.33, 33.33, 33.34 ] },
            { label: '25/50/25', widths: [ 25, 50, 25 ] },
            { label: '50/25/25', widths: [ 50, 25, 25 ] },
            { label: '25/25/50', widths: [ 25, 25, 50 ] },
        ],
        4: [
            { label: __( 'Equal', 'rockythemes-invoice-builder-for-woocommerce' ), widths: [ 25, 25, 25, 25 ] },
            { label: '40/20/20/20', widths: [ 40, 20, 20, 20 ] },
            { label: '20/30/30/20', widths: [ 20, 30, 30, 20 ] },
            { label: '10/40/40/10', widths: [ 10, 40, 40, 10 ] },
        ],
    };
    const presets = presetMap[ columnCount ] || presetMap[ 2 ];

    return (
        <div className="wpinvoice-property-control wpinvoice-column-widths-control">
            <label>{ __( 'Column Widths', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
            <div className="wpinvoice-column-widths-list">
                { widths.slice( 0, columnCount ).map( ( width, index ) => (
                    <div key={ index } className="wpinvoice-column-width-item">
                        <span className="column-label">{ sprintf( __( 'Col %d', 'rockythemes-invoice-builder-for-woocommerce' ), index + 1 ) }</span>
                        <div className="wpinvoice-slider-with-input">
                            <input
                                type="range"
                                min="10"
                                max="90"
                                value={ width }
                                onChange={ ( e ) =>
                                    handleSliderChange( index, parseFloat( e.target.value ) )
                                }
                                onMouseDown={ handleSliderStart }
                                onMouseUp={ handleSliderEnd }
                                onTouchStart={ handleSliderStart }
                                onTouchEnd={ handleSliderEnd }
                            />
                            <div className="wpinvoice-slider-input-wrapper">
                                <input
                                    type="number"
                                    min="10"
                                    max="90"
                                    value={ Math.round( width ) }
                                    onChange={ ( e ) => {
                                        const newValue = parseFloat( e.target.value );
                                        if ( ! isNaN( newValue ) ) {
                                            handleInputChange( index, Math.min( 90, Math.max( 10, newValue ) ) );
                                        }
                                    } }
                                />
                                <span className="wpinvoice-slider-unit">%</span>
                            </div>
                        </div>
                    </div>
                ) ) }
            </div>
            <div className="wpinvoice-column-presets">
                <div className="preset-label">{ __( 'Presets', 'rockythemes-invoice-builder-for-woocommerce' ) }</div>
                <div className="preset-buttons">
                    { presets.map( ( preset, index ) => (
                        <button
                            key={ index }
                            type="button"
                            onClick={ () => applyPreset( preset.widths ) }
                        >
                            { preset.label }
                        </button>
                    ) ) }
                </div>
            </div>
        </div>
    );
}

/**
 * Properties Panel component.
 *
 * @return {JSX.Element} PropertiesPanel component.
 */
export default function PropertiesPanel() {
    const dispatch = useDispatch();
    const [ openPickerId, setOpenPickerId ] = useState( null );
    const {
        selectedElementId,
        selectedSection,
        selectedParentElementId,
        selectedColumnIndex,
        selectedSectionForEdit,
        selectedColumnForEdit,
        elements,
        template,
        previewOrder,
        previewOrderFailed,
        previewOrdersList,
        isLoadingOrders,
    } = useSelector( ( state ) => state.template );
    // Fetch orders list on mount
    useEffect( () => {
        dispatch( fetchOrders() );
    }, [ dispatch ] );

    // Restore preview order from saved settings when template loads
    useEffect( () => {
        const savedOrderId = template?.settings?.previewOrderId;
        if ( savedOrderId && ! previewOrder && ! previewOrderFailed && ! isLoadingOrders ) {
            dispatch( fetchOrderForPreview( savedOrderId ) );
        }
    }, [ template?.settings?.previewOrderId, previewOrder, previewOrderFailed, isLoadingOrders, dispatch ] );

    /**
     * Update template document setting.
     *
     * @param {string} key   Setting key.
     * @param {*}      value Setting value.
     */
    const updateDocumentSetting = ( key, value ) => {
        dispatch( updateTemplateSettings( {
            settings: {
                ...( template?.settings || {} ),
                [ key ]: value,
            },
            // Also update top-level for convenience
            [ key ]: value,
        } ) );
    };

    /**
     * Update document setting without saving to history.
     * Used for intermediate updates during color picker drag.
     */
    const updateDocumentSettingSilent = ( key, value ) => {
        dispatch( updateTemplateSettingsSilent( {
            settings: {
                ...( template?.settings || {} ),
                [ key ]: value,
            },
            [ key ]: value,
        } ) );
    };

    // Check if the selected element is inside a column.
    const isColumnElement = selectedParentElementId !== null && selectedColumnIndex !== null;

    // Find the selected element.
    let selectedElement = null;
    if ( selectedElementId && selectedSection ) {
        if ( isColumnElement ) {
            // Find element inside a column
            const parentElement = elements[ selectedSection ].find(
                ( el ) => el.id === selectedParentElementId
            );
            if ( parentElement?.settings?.columns?.[ selectedColumnIndex ] ) {
                selectedElement = parentElement.settings.columns[ selectedColumnIndex ].find(
                    ( el ) => el.id === selectedElementId
                );
            }
        } else {
            // Find top-level element
            selectedElement = elements[ selectedSection ].find(
                ( el ) => el.id === selectedElementId
            );
        }
    }

    /**
     * Update element setting (with history).
     *
     * @param {string} key   Setting key.
     * @param {*}      value Setting value.
     */
    const updateSetting = ( key, value ) => {
        if ( selectedElementId && selectedSection ) {
            if ( isColumnElement ) {
                // Update element inside a column
                dispatch(
                    updateColumnElement( {
                        section: selectedSection,
                        parentElementId: selectedParentElementId,
                        columnIndex: selectedColumnIndex,
                        elementId: selectedElementId,
                        settings: { [ key ]: value },
                    } )
                );
            } else {
                // Update top-level element
                dispatch(
                    updateElement( {
                        elementId: selectedElementId,
                        section: selectedSection,
                        settings: { [ key ]: value },
                    } )
                );
            }
        }
    };

    /**
     * Update element setting without saving to history.
     * Used for intermediate updates during color picker drag or slider drag.
     *
     * @param {string} key   Setting key.
     * @param {*}      value Setting value.
     */
    const updateSettingSilent = ( key, value ) => {
        if ( selectedElementId && selectedSection ) {
            if ( isColumnElement ) {
                dispatch(
                    updateColumnElementSilent( {
                        section: selectedSection,
                        parentElementId: selectedParentElementId,
                        columnIndex: selectedColumnIndex,
                        elementId: selectedElementId,
                        settings: { [ key ]: value },
                    } )
                );
            } else {
                dispatch(
                    updateElementSilent( {
                        elementId: selectedElementId,
                        section: selectedSection,
                        settings: { [ key ]: value },
                    } )
                );
            }
        }
    };

    /**
     * Commit current state to history.
     * Called after completing an interactive operation (color picker, slider).
     */
    const commitHistory = () => {
        dispatch( commitToHistory() );
    };

    /**
     * Get props for ColorControl with debounced history support.
     *
     * @param {string}  settingKey   The setting key to update.
     * @param {boolean} isDocSetting Whether this is a document setting.
     * @return {Object} Props for ColorControl.
     */
    const getColorProps = ( settingKey, isDocSetting = false ) => ( {
        onChange: ( v ) => isDocSetting ? updateDocumentSetting( settingKey, v ) : updateSetting( settingKey, v ),
        onChangeSilent: ( v ) => isDocSetting ? updateDocumentSettingSilent( settingKey, v ) : updateSettingSilent( settingKey, v ),
        onCommit: commitHistory,
    } );

    /**
     * Get props for SliderWithInput with debounced history support.
     *
     * @param {string}  settingKey   The setting key to update.
     * @param {boolean} isDocSetting Whether this is a document setting.
     * @return {Object} Props for SliderWithInput.
     */
    const getSliderProps = ( settingKey, isDocSetting = false ) => ( {
        onChange: ( v ) => isDocSetting ? updateDocumentSetting( settingKey, v ) : updateSetting( settingKey, v ),
        onChangeSilent: ( v ) => isDocSetting ? updateDocumentSettingSilent( settingKey, v ) : updateSettingSilent( settingKey, v ),
        onCommit: commitHistory,
    } );

    // Get element definition for property controls.
    const elementDef = selectedElement
        ? getElementDefinition( selectedElement.element_type )
        : null;

    // Section labels for display
    const sectionLabels = { header: __( 'Header', 'rockythemes-invoice-builder-for-woocommerce' ), content: __( 'Content', 'rockythemes-invoice-builder-for-woocommerce' ), footer: __( 'Footer', 'rockythemes-invoice-builder-for-woocommerce' ) };

    // If a section is selected for editing, show section properties
    if ( selectedSectionForEdit ) {
        const sectionPadding = template?.settings?.[ `${ selectedSectionForEdit }Padding` ] || { top: 0, right: 0, bottom: 0, left: 0 };
        const sectionBgColor = template?.settings?.[ `${ selectedSectionForEdit }BackgroundColor` ] || '';
        const sectionBgImage = template?.settings?.[ `${ selectedSectionForEdit }BackgroundImage` ] || '';
        const sectionBgPositionX = template?.settings?.[ `${ selectedSectionForEdit }BackgroundPositionX` ] ?? 0;
        const sectionBgPositionY = template?.settings?.[ `${ selectedSectionForEdit }BackgroundPositionY` ] ?? 0;
        const sectionBgWidth = template?.settings?.[ `${ selectedSectionForEdit }BackgroundWidth` ] ?? 100;

        return (
            <ColorPickerContext.Provider value={ { openPickerId, setOpenPickerId } }>
            <aside className="wpinvoice-editor-properties">
                <div className="wpinvoice-properties-header">
                    <h3>
                        <span className="dashicons dashicons-admin-page"></span>
                        { sprintf( __( '%s Section', 'rockythemes-invoice-builder-for-woocommerce' ), sectionLabels[ selectedSectionForEdit ] ) }
                    </h3>
                </div>
                <div className="wpinvoice-properties-content">
                    <CollapsibleSection
                        title={ __( 'Padding', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        icon="dashicons-editor-expand"
                        defaultOpen={ true }
                    >
                        <SpacingControl
                            label={ __( 'Padding (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            value={ sectionPadding }
                            onChange={ ( v ) => updateDocumentSetting( `${ selectedSectionForEdit }Padding`, v ) }
                        />
                    </CollapsibleSection>
                    <CollapsibleSection
                        title={ __( 'Background', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        icon="dashicons-format-image"
                        defaultOpen={ true }
                    >
                        <ColorControl
                            id={ `section-${ selectedSectionForEdit }-bg` }
                            label={ __( 'Background Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            value={ sectionBgColor }
                            { ...getColorProps( `${ selectedSectionForEdit }BackgroundColor`, true ) }
                        />
                        <div className="wpinvoice-property-control">
                            <label>{ __( 'Background Image', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                            <div className="wpinvoice-media-control">
                                { sectionBgImage ? (
                                    <div className="wpinvoice-media-preview">
                                        <img src={ sectionBgImage } alt="Background" />
                                        <button
                                            type="button"
                                            className="wpinvoice-media-remove"
                                            onClick={ () => updateDocumentSetting( `${ selectedSectionForEdit }BackgroundImage`, '' ) }
                                            title={ __( 'Remove image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        >
                                            <span className="dashicons dashicons-trash"></span>
                                        </button>
                                    </div>
                                ) : null }
                                <button
                                    type="button"
                                    className="button wpinvoice-media-upload"
                                    onClick={ () => {
                                        const frame = window.wp?.media( {
                                            title: __( 'Select Background Image', 'rockythemes-invoice-builder-for-woocommerce' ),
                                            button: { text: __( 'Use Image', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                            multiple: false,
                                        } );
                                        frame.on( 'select', () => {
                                            const attachment = frame.state().get( 'selection' ).first().toJSON();
                                            updateDocumentSetting( `${ selectedSectionForEdit }BackgroundImage`, attachment.url );
                                        } );
                                        frame.open();
                                    } }
                                >
                                    { sectionBgImage ? __( 'Change Image', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Select Image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                </button>
                            </div>
                        </div>
                        { sectionBgImage && (
                            <>
                                <RangeControl
                                    label={ __( 'X Position', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ sectionBgPositionX }
                                    onChange={ ( v ) => updateDocumentSetting( `${ selectedSectionForEdit }BackgroundPositionX`, v ) }
                                    min={ -350 }
                                    max={ 350 }
                                    unit="px"
                                />
                                <RangeControl
                                    label={ __( 'Y Position', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ sectionBgPositionY }
                                    onChange={ ( v ) => updateDocumentSetting( `${ selectedSectionForEdit }BackgroundPositionY`, v ) }
                                    min={ -350 }
                                    max={ 350 }
                                    unit="px"
                                />
                                <RangeControl
                                    label={ __( 'Image Scale', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ sectionBgWidth }
                                    onChange={ ( v ) => updateDocumentSetting( `${ selectedSectionForEdit }BackgroundWidth`, v ) }
                                    min={ 10 }
                                    max={ 200 }
                                />
                            </>
                        ) }
                    </CollapsibleSection>
                </div>
            </aside>
            </ColorPickerContext.Provider>
        );
    }

    // If a column is selected for editing, show column properties
    if ( selectedColumnForEdit ) {
        const { parentElementId, columnIndex } = selectedColumnForEdit;
        const parentElement = elements[ selectedSection ]?.find( ( el ) => el.id === parentElementId );
        const columnSettings = parentElement?.settings?.columnSettings?.[ columnIndex ] || {
            padding: { top: 0, right: 0, bottom: 0, left: 0 },
            backgroundColor: '',
            backgroundImage: '',
            backgroundPosition: 'center center',
            backgroundSize: 'cover',
        };

        const updateColSetting = ( key, value ) => {
            dispatch( updateColumnSettings( {
                section: selectedSection,
                parentElementId,
                columnIndex,
                settings: { [ key ]: value },
            } ) );
        };

        const updateColSettingSilent = ( key, value ) => {
            dispatch( updateColumnSettingsSilent( {
                section: selectedSection,
                parentElementId,
                columnIndex,
                settings: { [ key ]: value },
            } ) );
        };

        const getColColorProps = ( settingKey ) => ( {
            onChange: ( v ) => updateColSetting( settingKey, v ),
            onChangeSilent: ( v ) => updateColSettingSilent( settingKey, v ),
            onCommit: commitHistory,
        } );

        return (
            <ColorPickerContext.Provider value={ { openPickerId, setOpenPickerId } }>
            <aside className="wpinvoice-editor-properties">
                <div className="wpinvoice-properties-header">
                    <h3>
                        <span className="dashicons dashicons-columns"></span>
                        { sprintf( __( 'Column %d Settings', 'rockythemes-invoice-builder-for-woocommerce' ), columnIndex + 1 ) }
                    </h3>
                </div>
                <div className="wpinvoice-properties-content">
                    <CollapsibleSection
                        title={ __( 'Padding', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        icon="dashicons-editor-expand"
                        defaultOpen={ true }
                    >
                        <SpacingControl
                            label={ __( 'Padding (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            value={ columnSettings.padding }
                            onChange={ ( v ) => updateColSetting( 'padding', v ) }
                        />
                    </CollapsibleSection>
                    <CollapsibleSection
                        title={ __( 'Background', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        icon="dashicons-format-image"
                        defaultOpen={ true }
                    >
                        <ColorControl
                            id={ `column-${ parentElementId }-${ columnIndex }-bg` }
                            label={ __( 'Background Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            value={ columnSettings.backgroundColor }
                            { ...getColColorProps( 'backgroundColor' ) }
                        />
                        <div className="wpinvoice-property-control">
                            <label>{ __( 'Background Image', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                            <div className="wpinvoice-media-control">
                                { columnSettings.backgroundImage ? (
                                    <div className="wpinvoice-media-preview">
                                        <img src={ columnSettings.backgroundImage } alt="Background" />
                                        <button
                                            type="button"
                                            className="wpinvoice-media-remove"
                                            onClick={ () => updateColSetting( 'backgroundImage', '' ) }
                                            title={ __( 'Remove image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        >
                                            <span className="dashicons dashicons-trash"></span>
                                        </button>
                                    </div>
                                ) : null }
                                <button
                                    type="button"
                                    className="button wpinvoice-media-upload"
                                    onClick={ () => {
                                        const frame = window.wp?.media( {
                                            title: __( 'Select Background Image', 'rockythemes-invoice-builder-for-woocommerce' ),
                                            button: { text: __( 'Use Image', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                            multiple: false,
                                        } );
                                        frame.on( 'select', () => {
                                            const attachment = frame.state().get( 'selection' ).first().toJSON();
                                            updateColSetting( 'backgroundImage', attachment.url );
                                        } );
                                        frame.open();
                                    } }
                                >
                                    { columnSettings.backgroundImage ? __( 'Change Image', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Select Image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                </button>
                            </div>
                        </div>
                        { columnSettings.backgroundImage && (
                            <>
                                <RangeControl
                                    label={ __( 'X Position', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ columnSettings.backgroundPositionX ?? 0 }
                                    onChange={ ( v ) => updateColSetting( 'backgroundPositionX', v ) }
                                    min={ -350 }
                                    max={ 350 }
                                    unit="px"
                                />
                                <RangeControl
                                    label={ __( 'Y Position', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ columnSettings.backgroundPositionY ?? 0 }
                                    onChange={ ( v ) => updateColSetting( 'backgroundPositionY', v ) }
                                    min={ -350 }
                                    max={ 350 }
                                    unit="px"
                                />
                                <RangeControl
                                    label={ __( 'Image Scale', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ columnSettings.backgroundWidth ?? 100 }
                                    onChange={ ( v ) => updateColSetting( 'backgroundWidth', v ) }
                                    min={ 10 }
                                    max={ 200 }
                                />
                            </>
                        ) }
                    </CollapsibleSection>
                    <CollapsibleSection
                        title={ __( 'Border', 'rockythemes-invoice-builder-for-woocommerce' ) }
                        icon="dashicons-editor-table"
                        defaultOpen={ false }
                    >
                        <BorderControl
                            settings={ columnSettings }
                            colorId={ `column-${ parentElementId }-${ columnIndex }-border` }
                            onChange={ updateColSetting }
                            colorProps={ getColColorProps }
                        />
                    </CollapsibleSection>
                </div>
            </aside>
            </ColorPickerContext.Provider>
        );
    }

    return (
        <ColorPickerContext.Provider value={ { openPickerId, setOpenPickerId } }>
        <aside className="wpinvoice-editor-properties">
            <div className="wpinvoice-properties-content">
                { ! selectedElement ? (
                    <div className="wpinvoice-document-settings">
                        {/* Section 1: Preview Order (open by default) */}
                        <CollapsibleSection
                            title={ __( 'Preview Order', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            icon="dashicons-visibility"
                            defaultOpen={ true }
                        >
                            <p className="wpinvoice-settings-description">
                                { __( 'Select an order to preview with real data.', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            </p>
                            <div className="wpinvoice-property-control">
                                <select
                                    value={ template?.settings?.previewOrderId || '' }
                                    onChange={ ( e ) => {
                                        const orderId = e.target.value;
                                        if ( orderId ) {
                                            dispatch( fetchOrderForPreview( orderId ) );
                                            // Save to template settings for persistence
                                            updateDocumentSetting( 'previewOrderId', orderId );
                                        } else {
                                            dispatch( clearPreviewOrder() );
                                            // Clear from template settings
                                            updateDocumentSetting( 'previewOrderId', '' );
                                        }
                                    } }
                                    disabled={ isLoadingOrders }
                                >
                                    <option value="">{ __( 'Sample Data (Default)', 'rockythemes-invoice-builder-for-woocommerce' ) }</option>
                                    { previewOrdersList.map( ( order ) => (
                                        <option key={ order.id } value={ order.id }>
                                            #{ order.number } - { order.customer } (${ parseFloat( order.total ).toFixed( 2 ) })
                                        </option>
                                    ) ) }
                                </select>
                            </div>
                            { isLoadingOrders && (
                                <div className="wpinvoice-order-loading">
                                    <span className="wpinvoice-spinner"></span>
                                    <span>{ __( 'Loading order details...', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                                </div>
                            ) }
                            { previewOrder && ! isLoadingOrders && (
                                <>
                                    <div className="wpinvoice-preview-order-info">
                                        <div className="order-info-row">
                                            <span className="order-info-label">{ __( 'Order:', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                                            <span className="order-info-value">#{ previewOrder.number }</span>
                                        </div>
                                        <div className="order-info-row">
                                            <span className="order-info-label">{ __( 'Customer:', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                                            <span className="order-info-value">{ previewOrder.customer?.name }</span>
                                        </div>
                                        <div className="order-info-row">
                                            <span className="order-info-label">{ __( 'Total:', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                                            <span className="order-info-value">{ previewOrder.currency }{ parseFloat( previewOrder.total ).toFixed( 2 ) }</span>
                                        </div>
                                        <div className="order-info-row">
                                            <span className="order-info-label">{ __( 'Items:', 'rockythemes-invoice-builder-for-woocommerce' ) }</span>
                                            <span className="order-info-value">{ previewOrder.items?.length || 0 }</span>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        className="button button-primary wpinvoice-update-all-btn"
                                        onClick={ () => {
                                            if ( template?.settings?.previewOrderId ) {
                                                dispatch( fetchOrderForPreview( template.settings.previewOrderId ) );
                                            }
                                        } }
                                        disabled={ isLoadingOrders }
                                    >
                                        <span className={ `dashicons dashicons-update${ isLoadingOrders ? ' is-loading' : '' }` }></span>
                                        { isLoadingOrders ? __( 'Updating...', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Update All Elements', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    </button>
                                </>
                            ) }
                            { previewOrdersList.length === 0 && ! isLoadingOrders && (
                                <p className="wpinvoice-no-orders-notice">
                                    { __( 'No orders found. Preview will use sample data.', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                </p>
                            ) }
                        </CollapsibleSection>

                        {/* Section 2: Document Settings */}
                        <CollapsibleSection
                            title={ __( 'Document Settings', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            icon="dashicons-media-document"
                            defaultOpen={ false }
                        >
                            <div className="wpinvoice-settings-section">
                                <h4>{ __( 'Default Typography', 'rockythemes-invoice-builder-for-woocommerce' ) }</h4>
                                <p className="wpinvoice-settings-description">
                                    { __( 'Elements inherit these values unless overridden.', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                </p>
                                <div className="wpinvoice-property-control">
                                    <label>{ __( 'Font Family', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                    <SearchableFontSelect
                                        value={ template?.settings?.defaultFontFamily || 'Arial, sans-serif' }
                                        onChange={ ( v ) => updateDocumentSetting( 'defaultFontFamily', v ) }
                                    />
                                </div>
                                <div className="wpinvoice-property-control wpinvoice-font-size-control">
                                    <label>{ __( 'Font Size', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                    <div className="wpinvoice-font-size-input">
                                        <input
                                            type="number"
                                            value={ template?.settings?.defaultFontSize ?? 12 }
                                            onChange={ ( e ) => updateDocumentSetting( 'defaultFontSize', parseInt( e.target.value, 10 ) || 12 ) }
                                            min="8"
                                            max="72"
                                        />
                                        <span className="unit">px</span>
                                    </div>
                                </div>
                                <div className="wpinvoice-property-control wpinvoice-font-line-height-control">
                                    <label>{ __( 'Line Height', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                    <div className="wpinvoice-font-line-height-input">
                                        <input
                                            type="number"
                                            value={ template?.settings?.defaultLineHeight ?? '' }
                                            onChange={ ( e ) => updateDocumentSetting( 'defaultLineHeight', e.target.value ? parseFloat( e.target.value ) : '' ) }
                                            placeholder="Default"
                                            min="0.5"
                                            max="5"
                                            step="0.1"
                                        />
                                    </div>
                                </div>
                                <SelectControl
                                    label={ __( 'Font Weight', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ template?.settings?.defaultFontWeight || 'normal' }
                                    options={ [
                                        { value: '300', label: __( 'Light (300)', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: 'normal', label: __( 'Normal (400)', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: '500', label: __( 'Medium (500)', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: '600', label: __( 'Semi Bold (600)', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: 'bold', label: __( 'Bold (700)', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                    ] }
                                    onChange={ ( v ) => updateDocumentSetting( 'defaultFontWeight', v ) }
                                />
                                <SelectControl
                                    label={ __( 'Font Style', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ template?.settings?.defaultFontStyle || '' }
                                    options={ [
                                        { value: '', label: __( 'Normal', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: 'italic', label: __( 'Italic', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                    ] }
                                    onChange={ ( v ) => updateDocumentSetting( 'defaultFontStyle', v ) }
                                />
                                <ColorControl
                                    id="doc-defaultColor"
                                    label={ __( 'Text Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ template?.settings?.defaultColor || '#333333' }
                                    { ...getColorProps( 'defaultColor', true ) }
                                />
                                <ColorControl
                                    id="doc-defaultHeadingColor"
                                    label={ __( 'Heading Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ template?.settings?.defaultHeadingColor || '#000000' }
                                    { ...getColorProps( 'defaultHeadingColor', true ) }
                                />
                            </div>

                            <div className="wpinvoice-settings-section">
                                <h4>{ __( 'Page Padding (mm)', 'rockythemes-invoice-builder-for-woocommerce' ) }</h4>
                                <div className="wpinvoice-margins-grid">
                                    <div className="margin-row margin-top">
                                        <TextControl
                                            label={ __( 'Top', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            type="number"
                                            value={ template?.settings?.paddingTop ?? 20 }
                                            onChange={ ( v ) => updateDocumentSetting( 'paddingTop', parseInt( v, 10 ) || 0 ) }
                                        />
                                    </div>
                                    <div className="margin-row margin-sides">
                                        <TextControl
                                            label={ __( 'Left', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            type="number"
                                            value={ template?.settings?.paddingLeft ?? 20 }
                                            onChange={ ( v ) => updateDocumentSetting( 'paddingLeft', parseInt( v, 10 ) || 0 ) }
                                        />
                                        <TextControl
                                            label={ __( 'Right', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            type="number"
                                            value={ template?.settings?.paddingRight ?? 20 }
                                            onChange={ ( v ) => updateDocumentSetting( 'paddingRight', parseInt( v, 10 ) || 0 ) }
                                        />
                                    </div>
                                    <div className="margin-row margin-bottom">
                                        <TextControl
                                            label={ __( 'Bottom', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            type="number"
                                            value={ template?.settings?.paddingBottom ?? 20 }
                                            onChange={ ( v ) => updateDocumentSetting( 'paddingBottom', parseInt( v, 10 ) || 0 ) }
                                        />
                                    </div>
                                </div>
                            </div>

                            <div className="wpinvoice-settings-section">
                                <h4>{ __( 'Background', 'rockythemes-invoice-builder-for-woocommerce' ) }</h4>
                                <ColorControl
                                    id="doc-backgroundColor"
                                    label={ __( 'Background Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ template?.settings?.backgroundColor || '#ffffff' }
                                    { ...getColorProps( 'backgroundColor', true ) }
                                />
                            </div>

                            <div className="wpinvoice-settings-section">
                                <h4>{ __( 'Border', 'rockythemes-invoice-builder-for-woocommerce' ) }</h4>
                                <BorderControl
                                    settings={ template?.settings || {} }
                                    colorId="doc-border"
                                    onChange={ updateDocumentSetting }
                                    colorProps={ ( key ) => getColorProps( key, true ) }
                                />
                            </div>
                        </CollapsibleSection>

                        {/* Section 3: Watermark */}
                        <CollapsibleSection
                            title={ __( 'Watermark', 'rockythemes-invoice-builder-for-woocommerce' ) }
                            icon="dashicons-format-image"
                            defaultOpen={ false }
                        >
                            <div className="wpinvoice-property-control">
                                <label>{ __( 'Watermark Image', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                <div className="wpinvoice-media-control">
                                    { template?.settings?.watermarkImage ? (
                                        <div className="wpinvoice-media-preview">
                                            <img
                                                src={ template.settings.watermarkImage }
                                                alt="Watermark"
                                            />
                                            <button
                                                type="button"
                                                className="wpinvoice-media-remove"
                                                onClick={ () => updateDocumentSetting( 'watermarkImage', '' ) }
                                                title={ __( 'Remove watermark', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            >
                                                <span className="dashicons dashicons-trash"></span>
                                            </button>
                                        </div>
                                    ) : null }
                                    <button
                                        type="button"
                                        className="button wpinvoice-media-select"
                                        onClick={ () => {
                                            const frame = window.wp.media( {
                                                title: __( 'Select Watermark Image', 'rockythemes-invoice-builder-for-woocommerce' ),
                                                button: { text: __( 'Use as Watermark', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                                multiple: false,
                                                library: { type: 'image' },
                                            } );
                                            frame.on( 'select', () => {
                                                const attachment = frame.state().get( 'selection' ).first().toJSON();
                                                updateDocumentSetting( 'watermarkImage', attachment.url );
                                            } );
                                            frame.open();
                                        } }
                                    >
                                        <span className="dashicons dashicons-format-image"></span>
                                        { template?.settings?.watermarkImage ? __( 'Change Image', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Select Image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    </button>
                                </div>
                            </div>
                            <SliderWithInput
                                label={ __( 'Opacity', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                value={ template?.settings?.watermarkOpacity ?? 30 }
                                min={ 0 }
                                max={ 100 }
                                unit="%"
                                { ...getSliderProps( 'watermarkOpacity', true ) }
                            />
                            <SliderWithInput
                                label={ __( 'Scale', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                value={ template?.settings?.watermarkScale ?? 100 }
                                min={ 10 }
                                max={ 200 }
                                unit="%"
                                { ...getSliderProps( 'watermarkScale', true ) }
                            />
                            <SliderWithInput
                                label={ __( 'Rotation', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                value={ template?.settings?.watermarkRotation ?? 0 }
                                min={ -180 }
                                max={ 180 }
                                unit="°"
                                { ...getSliderProps( 'watermarkRotation', true ) }
                            />
                            <SliderWithInput
                                label={ __( 'Vertical Position (Y)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                value={ template?.settings?.watermarkTop ?? 50 }
                                min={ 0 }
                                max={ 100 }
                                unit="%"
                                { ...getSliderProps( 'watermarkTop', true ) }
                            />
                            <SliderWithInput
                                label={ __( 'Horizontal Position (X)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                value={ template?.settings?.watermarkLeft ?? 50 }
                                min={ 0 }
                                max={ 100 }
                                unit="%"
                                { ...getSliderProps( 'watermarkLeft', true ) }
                            />
                            
                        </CollapsibleSection>
                    </div>
                ) : (
                    <>
                        <div className="wpinvoice-properties-element-type">
                            <span className={ `dashicons ${ elementDef?.icon || 'dashicons-admin-generic' }` }></span>
                            { getElementLabel( selectedElement.element_type, window.wpinvoiceProEditor?.templateType ) }
                        </div>

                        <div className="wpinvoice-properties-controls">
                            { /* ========== 1. CONTENT CONTROLS (First) ========== */ }

                            { /* Company Details - Display Fields toggles */ }
                            { selectedElement.element_type === 'company_details' && (
                                <CollapsibleSection
                                    title={ __( 'Display Fields', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    icon="dashicons-visibility"
                                    defaultOpen={ true }
                                >
                                    <CheckboxControl
                                        label={ __( 'Company Name', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showCompanyName !== false }
                                        onChange={ ( v ) => updateSetting( 'showCompanyName', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Address', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showAddress !== false }
                                        onChange={ ( v ) => updateSetting( 'showAddress', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Phone', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showPhone !== false }
                                        onChange={ ( v ) => updateSetting( 'showPhone', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Email', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showEmail !== false }
                                        onChange={ ( v ) => updateSetting( 'showEmail', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Website', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showWebsite === true }
                                        onChange={ ( v ) => updateSetting( 'showWebsite', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Tax ID / VAT Number', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showTaxId === true }
                                        onChange={ ( v ) => updateSetting( 'showTaxId', v ) }
                                    />
                                </CollapsibleSection>
                            ) }

                            { /* Customer Details - Display Fields toggles */ }
                            { ( selectedElement.element_type === 'customer_details' || selectedElement.element_type === 'customer_shipping' ) && (
                                <CollapsibleSection
                                    title={ __( 'Display Fields', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    icon="dashicons-visibility"
                                    defaultOpen={ true }
                                >
                                    <CheckboxControl
                                        label={ __( 'Label', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showLabel !== false }
                                        onChange={ ( v ) => updateSetting( 'showLabel', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Customer Name', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showName !== false }
                                        onChange={ ( v ) => updateSetting( 'showName', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Address', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showAddress !== false }
                                        onChange={ ( v ) => updateSetting( 'showAddress', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'City / State / Postcode', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showCity !== false }
                                        onChange={ ( v ) => updateSetting( 'showCity', v ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Country', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showCountry !== false }
                                        onChange={ ( v ) => updateSetting( 'showCountry', v ) }
                                    />
                                </CollapsibleSection>
                            ) }

                            { elementDef?.properties?.includes( 'text' ) && (
                                <TextControlWithVariables
                                    label={ __( 'Text', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.text }
                                    onChange={ ( value ) => updateSetting( 'text', value ) }
                                    multiline={ true }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'label' ) && (
                                <TextControlWithVariables
                                    label={ __( 'Label', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.label }
                                    onChange={ ( value ) => updateSetting( 'label', value ) }
                                />
                            ) }

                            { /* Payment Details element - Bank fields */ }
                            { elementDef?.properties?.includes( 'bank' ) && (
                                <TextControl
                                    label={ __( 'Bank Name', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.bank }
                                    onChange={ ( value ) => updateSetting( 'bank', value ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'bankDetails' ) && (
                                <TextControl
                                    label={ __( 'Bank Details', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.bankDetails }
                                    onChange={ ( value ) => updateSetting( 'bankDetails', value ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'imageUrl' ) && (
                                <div className="wpinvoice-property-control">
                                    <label>{ __( 'Image', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                    <div className="wpinvoice-media-control">
                                        { selectedElement.settings.imageUrl ? (
                                            <div className="wpinvoice-media-preview">
                                                <img
                                                    src={ selectedElement.settings.imageUrl }
                                                    alt="Selected"
                                                />
                                                <button
                                                    type="button"
                                                    className="wpinvoice-media-remove"
                                                    onClick={ () => updateSetting( 'imageUrl', '' ) }
                                                    title={ __( 'Remove image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                                >
                                                    <span className="dashicons dashicons-trash"></span>
                                                </button>
                                            </div>
                                        ) : null }
                                        <button
                                            type="button"
                                            className="button wpinvoice-media-select"
                                            onClick={ () => {
                                                const frame = window.wp.media( {
                                                    title: selectedElement.element_type === 'logo' ? __( 'Select Logo', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Select Image', 'rockythemes-invoice-builder-for-woocommerce' ),
                                                    button: { text: __( 'Use Image', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                                    multiple: false,
                                                    library: { type: 'image' },
                                                } );
                                                frame.on( 'select', () => {
                                                    const attachment = frame.state().get( 'selection' ).first().toJSON();
                                                    updateSetting( 'imageUrl', attachment.url );
                                                } );
                                                frame.open();
                                            } }
                                        >
                                            <span className="dashicons dashicons-format-image"></span>
                                            { selectedElement.settings.imageUrl ? __( 'Change Image', 'rockythemes-invoice-builder-for-woocommerce' ) : __( 'Select Image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        </button>
                                    </div>
                                </div>
                            ) }

                            { elementDef?.properties?.includes( 'imageLink' ) && (
                                <TextControl
                                    label={ __( 'Image Link URL', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.imageLink }
                                    onChange={ ( value ) => updateSetting( 'imageLink', value ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'maxWidth' ) && (
                                <TextControl
                                    label={ __( 'Max Width (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    type="number"
                                    value={ selectedElement.settings.maxWidth }
                                    onChange={ ( value ) => updateSetting( 'maxWidth', parseInt( value, 10 ) ) }
                                />
                            ) }

                            { /* Date element controls */ }
                            { elementDef?.properties?.includes( 'dateFormat' ) && (
                                <SelectControl
                                    label={ __( 'Date Format', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.dateFormat }
                                    options={ [
                                        { value: 'MM/DD/YYYY', label: 'MM/DD/YYYY (01/08/2026)' },
                                        { value: 'DD/MM/YYYY', label: 'DD/MM/YYYY (08/01/2026)' },
                                        { value: 'YYYY-MM-DD', label: 'YYYY-MM-DD (2026-01-08)' },
                                        { value: 'DD-MM-YYYY', label: 'DD-MM-YYYY (08-01-2026)' },
                                        { value: 'MMM DD, YYYY', label: 'MMM DD, YYYY (Jan 08, 2026)' },
                                        { value: 'DD MMM YYYY', label: 'DD MMM YYYY (08 Jan 2026)' },
                                        { value: 'MMMM DD, YYYY', label: 'MMMM DD, YYYY (January 08, 2026)' },
                                    ] }
                                    onChange={ ( value ) => updateSetting( 'dateFormat', value ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'previewDate' ) && (
                                <DatePickerControl
                                    label={ __( 'Preview Date', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.previewDate }
                                    onChange={ ( value ) => updateSetting( 'previewDate', value ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'daysAfterIssue' ) && (
                                <TextControl
                                    label={ __( 'Days After Issue Date', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    type="number"
                                    value={ selectedElement.settings.daysAfterIssue }
                                    onChange={ ( value ) => updateSetting( 'daysAfterIssue', parseInt( value, 10 ) || 0 ) }
                                />
                            ) }

                            { /* Products Table element - special grouped controls */ }
                            { selectedElement.element_type === 'products_table' && (
                                <>
                                    <CheckboxControl
                                        label={ __( 'Show Product Image', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showImage }
                                        onChange={ ( value ) => updateSetting( 'showImage', value ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Show SKU Column', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        checked={ selectedElement.settings.showSku }
                                        onChange={ ( value ) => updateSetting( 'showSku', value ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Hide Prices', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        help="Hide the Price and Total columns"
                                        checked={ selectedElement.settings.hidePrices }
                                        onChange={ ( value ) => updateSetting( 'hidePrices', value ) }
                                    />
                                    <CheckboxControl
                                        label={ __( 'Show Sale Price', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        help="Display regular price crossed out with sale price below"
                                        checked={ selectedElement.settings.showSalePrice }
                                        onChange={ ( value ) => updateSetting( 'showSalePrice', value ) }
                                    />

                                    <CollapsibleSection
                                        title={ __( 'Table Heading', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        icon="dashicons-editor-table"
                                        defaultOpen={ false }
                                    >
                                        <div className="wpinvoice-property-control">
                                            <label>{ __( 'Font Family', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                            <SearchableFontSelect
                                                value={ selectedElement.settings.headerFontFamily || '' }
                                                onChange={ ( value ) => updateSetting( 'headerFontFamily', value ) }
                                            />
                                        </div>
                                        <TextControl
                                            label={ __( 'Font Size (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            type="number"
                                            value={ selectedElement.settings.headerFontSize }
                                            onChange={ ( value ) => updateSetting( 'headerFontSize', value ? parseInt( value, 10 ) : '' ) }
                                        />
                                        <div className="wpinvoice-property-control wpinvoice-font-line-height-control">
                                            <label>{ __( 'Line Height', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                            <div className="wpinvoice-font-line-height-input">
                                                <input
                                                    type="number"
                                                    value={ selectedElement.settings.headerLineHeight || '' }
                                                    onChange={ ( e ) => updateSetting( 'headerLineHeight', e.target.value ? parseFloat( e.target.value ) : '' ) }
                                                    placeholder="Default"
                                                    min="0.5"
                                                    max="5"
                                                    step="0.1"
                                                />
                                            </div>
                                        </div>
                                        <SelectControl
                                            label={ __( 'Font Weight', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            value={ selectedElement.settings.headerFontWeight }
                                            options={ FONT_WEIGHTS }
                                            onChange={ ( value ) => updateSetting( 'headerFontWeight', value ) }
                                        />
                                        <ColorControl
                                            id={ `${ selectedElementId }-headerColor` }
                                            label={ __( 'Text Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            value={ selectedElement.settings.headerColor }
                                            { ...getColorProps( 'headerColor' ) }
                                        />
                                        <ColorControl
                                            id={ `${ selectedElementId }-headerBackground` }
                                            label={ __( 'Background Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            value={ selectedElement.settings.headerBackground }
                                            { ...getColorProps( 'headerBackground' ) }
                                        />
                                        <BorderControl
                                            settings={ selectedElement.settings }
                                            prefix="heading"
                                            colorId={ `${ selectedElementId }-headingBorderColor` }
                                            onChange={ updateSetting }
                                            colorProps={ getColorProps }
                                        />
                                    </CollapsibleSection>

                                    <CollapsibleSection
                                        title={ __( 'Table Border', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        icon="dashicons-editor-table"
                                        defaultOpen={ false }
                                    >
                                        <BorderControl
                                            settings={ selectedElement.settings }
                                            prefix="table"
                                            colorId={ `${ selectedElementId }-tableBorderColor` }
                                            onChange={ updateSetting }
                                            colorProps={ getColorProps }
                                        />
                                    </CollapsibleSection>

                                    <CollapsibleSection
                                        title={ __( 'Product Listing', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        icon="dashicons-list-view"
                                        defaultOpen={ false }
                                    >
                                        <div className="wpinvoice-property-control">
                                            <label>{ __( 'Font Family', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                            <SearchableFontSelect
                                                value={ selectedElement.settings.fontFamily || '' }
                                                onChange={ ( value ) => updateSetting( 'fontFamily', value ) }
                                            />
                                        </div>
                                        <TextControl
                                            label={ __( 'Font Size (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            type="number"
                                            value={ selectedElement.settings.fontSize }
                                            onChange={ ( value ) => updateSetting( 'fontSize', value ? parseInt( value, 10 ) : '' ) }
                                        />
                                        <div className="wpinvoice-property-control wpinvoice-font-line-height-control">
                                            <label>{ __( 'Line Height', 'rockythemes-invoice-builder-for-woocommerce' ) }</label>
                                            <div className="wpinvoice-font-line-height-input">
                                                <input
                                                    type="number"
                                                    value={ selectedElement.settings.lineHeight || '' }
                                                    onChange={ ( e ) => updateSetting( 'lineHeight', e.target.value ? parseFloat( e.target.value ) : '' ) }
                                                    placeholder="Default"
                                                    min="0.5"
                                                    max="5"
                                                    step="0.1"
                                                />
                                            </div>
                                        </div>
                                        <SelectControl
                                            label={ __( 'Font Weight', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            value={ selectedElement.settings.fontWeight }
                                            options={ FONT_WEIGHTS }
                                            onChange={ ( value ) => updateSetting( 'fontWeight', value ) }
                                        />
                                        <ColorControl
                                            id={ `${ selectedElementId }-color` }
                                            label={ __( 'Text Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            value={ selectedElement.settings.color }
                                            { ...getColorProps( 'color' ) }
                                        />
                                        <ColorControl
                                            id={ `${ selectedElementId }-borderColor` }
                                            label={ __( 'Border Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            value={ selectedElement.settings.borderColor }
                                            { ...getColorProps( 'borderColor' ) }
                                        />
                                        <ColorControl
                                            id={ `${ selectedElementId }-alternateRowColor` }
                                            label={ __( 'Alternate Row Background', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                            value={ selectedElement.settings.alternateRowColor }
                                            { ...getColorProps( 'alternateRowColor' ) }
                                        />
                                        { selectedElement.settings.showSalePrice && (
                                            <>
                                                <ColorControl
                                                    id={ `${ selectedElementId }-regularPriceColor` }
                                                    label={ __( 'Regular Price Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                                    value={ selectedElement.settings.regularPriceColor || '#999999' }
                                                    { ...getColorProps( 'regularPriceColor' ) }
                                                />
                                                <ColorControl
                                                    id={ `${ selectedElementId }-salePriceColor` }
                                                    label={ __( 'Sale Price Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                                    value={ selectedElement.settings.salePriceColor || '#e74c3c' }
                                                    { ...getColorProps( 'salePriceColor' ) }
                                                />
                                            </>
                                        ) }
                                    </CollapsibleSection>
                                </>
                            ) }

                            { /* Payment Status element - special grouped controls */ }

                            { /* Generic showSku for non-products_table elements (if any) */ }
                            { elementDef?.properties?.includes( 'showSku' ) && selectedElement.element_type !== 'products_table' && (
                                <CheckboxControl
                                    label={ __( 'Show SKU', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    checked={ selectedElement.settings.showSku }
                                    onChange={ ( value ) => updateSetting( 'showSku', value ) }
                                />
                            ) }

                            { /* Divider element controls */ }
                            { elementDef?.properties?.includes( 'dividerStyle' ) && (
                                <SelectControl
                                    label={ __( 'Line Style', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.style }
                                    options={ [
                                        { value: 'solid', label: __( 'Solid', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: 'dashed', label: __( 'Dashed', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: 'dotted', label: __( 'Dotted', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                    ] }
                                    onChange={ ( value ) => updateSetting( 'style', value ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'thickness' ) && (
                                <TextControl
                                    label={ __( 'Thickness (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    type="number"
                                    value={ selectedElement.settings.thickness }
                                    onChange={ ( value ) => updateSetting( 'thickness', parseInt( value, 10 ) ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'width' ) && (
                                <TextControl
                                    label={ __( 'Width (px or %)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.width || '100%' }
                                    onChange={ ( value ) => updateSetting( 'width', value ) }
                                    help={ __( 'Enter a value like 200px or 50%', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                />
                            ) }

                            { /* Block placement for container elements (e.g. Columns):
                                 only meaningful when the width above is not full. */ }
                            { elementDef?.properties?.includes( 'blockAlign' ) && normalizeElementWidth( selectedElement.settings.width ) !== '100%' && (
                                <AlignmentControl
                                    label={ __( 'Alignment', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.blockAlign || 'left' }
                                    onChange={ ( value ) => updateSetting( 'blockAlign', value ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'alignment' ) && selectedElement.element_type === 'divider' && (
                                <SelectControl
                                    label={ __( 'Divider Alignment', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.alignment || 'center' }
                                    options={ [
                                        { value: 'left', label: __( 'Left', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: 'center', label: __( 'Center', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                        { value: 'right', label: __( 'Right', 'rockythemes-invoice-builder-for-woocommerce' ) },
                                    ] }
                                    onChange={ ( value ) => updateSetting( 'alignment', value ) }
                                />
                            ) }

                            { /* Icon + Text controls */ }

                            { /* Columns-specific controls */ }
                            { elementDef?.properties?.includes( 'columnCount' ) && (
                                <ColumnCountControl
                                    value={ selectedElement.settings.columnCount || 2 }
                                    onChange={ ( value ) => {
                                        const newCount = parseInt( value, 10 );
                                        const oldCount = selectedElement.settings.columnCount || 2;
                                        const oldColumns = selectedElement.settings.columns || [];
                                        const widths = Array( newCount ).fill( Math.round( ( 100 / newCount ) * 100 ) / 100 );
                                        // Ensure total is exactly 100
                                        widths[ newCount - 1 ] = Math.round( ( 100 - widths.slice( 0, -1 ).reduce( ( s, w ) => s + w, 0 ) ) * 100 ) / 100;

                                        // Preserve existing column elements
                                        let newColumns;
                                        const oldSettings = selectedElement.settings.columnSettings || [];
                                        let newColSettings;
                                        const defaultColSettings = { padding: { top: 0, right: 0, bottom: 0, left: 0 }, backgroundColor: '', backgroundImage: '', backgroundPosition: 'center center', borderWidth: { top: 0, right: 0, bottom: 0, left: 0 }, borderColor: '', borderStyle: 'solid', borderRadius: 0 };

                                        if ( newCount > oldCount ) {
                                            // Adding columns: keep existing and add empty ones
                                            newColumns = [ ...oldColumns ];
                                            newColSettings = [ ...oldSettings ];
                                            for ( let i = oldCount; i < newCount; i++ ) {
                                                newColumns.push( [] );
                                                newColSettings.push( { ...defaultColSettings, padding: { ...defaultColSettings.padding }, borderWidth: { ...defaultColSettings.borderWidth } } );
                                            }
                                        } else if ( newCount < oldCount ) {
                                            // Removing columns: keep first N columns, move elements from removed columns to last column
                                            newColumns = oldColumns.slice( 0, newCount );
                                            newColSettings = oldSettings.slice( 0, newCount );
                                            // Move elements from removed columns to the last remaining column
                                            const lastColumnIndex = newCount - 1;
                                            for ( let i = newCount; i < oldCount; i++ ) {
                                                if ( oldColumns[ i ] && oldColumns[ i ].length > 0 ) {
                                                    newColumns[ lastColumnIndex ] = [
                                                        ...( newColumns[ lastColumnIndex ] || [] ),
                                                        ...oldColumns[ i ],
                                                    ];
                                                }
                                            }
                                        } else {
                                            newColumns = oldColumns;
                                            newColSettings = oldSettings;
                                        }

                                        dispatch(
                                            updateElement( {
                                                elementId: selectedElementId,
                                                section: selectedSection,
                                                settings: {
                                                    columnCount: newCount,
                                                    columnWidths: widths,
                                                    columns: newColumns,
                                                    columnSettings: newColSettings,
                                                },
                                            } )
                                        );
                                    } }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'columnGap' ) && (
                                <TextControl
                                    label={ __( 'Column Gap (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    type="number"
                                    value={ selectedElement.settings.columnGap }
                                    onChange={ ( value ) => updateSetting( 'columnGap', parseInt( value, 10 ) || 0 ) }
                                />
                            ) }

                            { elementDef?.properties?.includes( 'columnWidths' ) && (
                                <ColumnWidthsControl
                                    columnCount={ selectedElement.settings.columnCount || 2 }
                                    widths={ selectedElement.settings.columnWidths || [ 50, 50 ] }
                                    onChange={ ( widths ) => updateSetting( 'columnWidths', widths ) }
                                    onChangeSilent={ ( widths ) => updateSettingSilent( 'columnWidths', widths ) }
                                    onCommit={ commitHistory }
                                />
                            ) }

                            { /* ========== 2. TYPOGRAPHY CONTROLS ========== */ }
                            { selectedElement.element_type !== 'products_table' && ( elementDef?.properties?.includes( 'fontFamily' ) ||
                                elementDef?.properties?.includes( 'fontSize' ) ||
                                elementDef?.properties?.includes( 'lineHeight' ) ||
                                elementDef?.properties?.includes( 'fontWeight' ) ||
                                elementDef?.properties?.includes( 'fontStyle' ) ) && (
                                <TypographyControl
                                    fontFamily={ selectedElement.settings.fontFamily }
                                    fontSize={ selectedElement.settings.fontSize }
                                    fontLineHeight={ selectedElement.settings.lineHeight }
                                    fontWeight={ selectedElement.settings.fontWeight }
                                    fontStyle={ selectedElement.settings.fontStyle }
                                    textTransform={ selectedElement.settings.textTransform }
                                    letterSpacing={ selectedElement.settings.letterSpacing }
                                    onFontFamilyChange={ ( value ) => updateSetting( 'fontFamily', value ) }
                                    onFontSizeChange={ ( value ) => updateSetting( 'fontSize', value ) }
                                    onFontLineHeightChange={ ( value ) => updateSetting( 'lineHeight', value ) }
                                    onFontWeightChange={ ( value ) => updateSetting( 'fontWeight', value ) }
                                    onFontStyleChange={ ( value ) => updateSetting( 'fontStyle', value ) }
                                    onTextTransformChange={ ( value ) => updateSetting( 'textTransform', value ) }
                                    onLetterSpacingChange={ ( value ) => updateSetting( 'letterSpacing', value ) }
                                    showFontFamily={ elementDef?.properties?.includes( 'fontFamily' ) }
                                    showFontSize={ elementDef?.properties?.includes( 'fontSize' ) }
                                    showFontLineHeight={ elementDef?.properties?.includes( 'lineHeight' ) }
                                    showFontWeight={ elementDef?.properties?.includes( 'fontWeight' ) }
                                    showFontStyle={ elementDef?.properties?.includes( 'fontStyle' ) }
                                    showTextTransform={ elementDef?.properties?.includes( 'textTransform' ) }
                                    showLetterSpacing={ elementDef?.properties?.includes( 'letterSpacing' ) }
                                />
                            ) }

                            { /* ========== 3. COLOR CONTROLS ========== */ }
                            { selectedElement.element_type !== 'products_table' && elementDef?.properties?.includes( 'color' ) && (
                                <ColorControl
                                    id={ `${ selectedElementId }-color` }
                                    label={ __( 'Text Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.color }
                                    { ...getColorProps( 'color' ) }
                                />
                            ) }

                            { /* Value-only typography (e.g. Total). Each field is empty
                                 by default and inherits from the typography above. Any
                                 element that declares 'valueFontSize' gets this. */ }
                            { elementDef?.properties?.includes( 'valueFontSize' ) && (
                                <CollapsibleSection
                                    title={ __( 'Value', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    icon="dashicons-money"
                                    defaultOpen={ false }
                                >
                                    <TextControl
                                        label={ __( 'Value Font Size (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        type="number"
                                        value={ selectedElement.settings.valueFontSize }
                                        onChange={ ( v ) => updateSetting( 'valueFontSize', '' === v ? '' : ( parseInt( v, 10 ) || '' ) ) }
                                    />
                                    <SelectControl
                                        label={ __( 'Value Font Weight', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        value={ selectedElement.settings.valueFontWeight || '' }
                                        options={ FONT_WEIGHTS }
                                        onChange={ ( v ) => updateSetting( 'valueFontWeight', v ) }
                                    />
                                    <ColorControl
                                        id={ `${ selectedElementId }-valueColor` }
                                        label={ __( 'Value Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                        value={ selectedElement.settings.valueColor }
                                        { ...getColorProps( 'valueColor' ) }
                                    />
                                </CollapsibleSection>
                            ) }

                            { elementDef?.properties?.includes( 'backgroundColor' ) && (
                                <ColorControl
                                    id={ `${ selectedElementId }-backgroundColor` }
                                    label={ __( 'Background Color', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.backgroundColor }
                                    { ...getColorProps( 'backgroundColor' ) }
                                />
                            ) }

                            { /* Generic border control (e.g. Total). Any element that
                                 declares 'borderWidth' in its schema gets this. */ }
                            { elementDef?.properties?.includes( 'borderWidth' ) && (
                                <CollapsibleSection
                                    title={ __( 'Border', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    icon="dashicons-editor-table"
                                    defaultOpen={ false }
                                >
                                    <BorderControl
                                        settings={ selectedElement.settings }
                                        colorId={ `${ selectedElementId }-borderColor` }
                                        onChange={ updateSetting }
                                        colorProps={ getColorProps }
                                    />
                                </CollapsibleSection>
                            ) }

                            { /* ========== 4. ALIGNMENT CONTROL ========== */ }
                            { elementDef?.properties?.includes( 'alignment' ) && (
                                <AlignmentControl
                                    label={ __( 'Alignment', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.alignment }
                                    onChange={ ( value ) => updateSetting( 'alignment', value ) }
                                    showJustify={ elementDef?.properties?.includes( 'valueWidth' ) }
                                />
                            ) }

                            { /* Justify mode controls - only shown when alignment is 'justify' */ }
                            { elementDef?.properties?.includes( 'valueWidth' ) && selectedElement.settings.alignment === 'justify' && (
                                <>
                                    <InnerAlignmentControl
                                        value={ selectedElement.settings.innerAlignment }
                                        onChange={ ( value ) => updateSetting( 'innerAlignment', value ) }
                                    />
                                    <FixedWidthControl
                                        value={ selectedElement.settings.valueWidth }
                                        innerAlignment={ selectedElement.settings.innerAlignment || 'right' }
                                        { ...getSliderProps( 'valueWidth' ) }
                                    />
                                </>
                            ) }

                            { /* ========== 5. PADDING + MARGIN CONTROLS (Last) ========== */ }
                            { elementDef?.properties?.includes( 'padding' ) && (
                                <SpacingControl
                                    label={ __( 'Padding (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.padding }
                                    onChange={ ( value ) => updateSetting( 'padding', value ) }
                                />
                            ) }
                            { elementDef?.properties?.includes( 'margin' ) && (
                                <SpacingControl
                                    label={ __( 'Margin (px)', 'rockythemes-invoice-builder-for-woocommerce' ) }
                                    value={ selectedElement.settings.margin }
                                    onChange={ ( value ) => updateSetting( 'margin', value ) }
                                />
                            ) }
                        </div>
                    </>
                ) }
            </div>
        </aside>
        </ColorPickerContext.Provider>
    );
}
