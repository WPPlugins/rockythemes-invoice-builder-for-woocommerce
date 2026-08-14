/**
 * Element Renderers Index.
 *
 * Exports all unified element renderer components.
 *
 * @package RockyThemes\WPInvoicePro
 */

// Base wrapper
export { default as ElementWrapper } from './ElementWrapper';

// Individual renderers
export { default as TextRenderer } from './TextRenderer';
export { default as LabelValueRenderer } from './LabelValueRenderer';
export { default as TotalRenderer } from './TotalRenderer';
export { default as CompanyDetailsRenderer } from './CompanyDetailsRenderer';
export { default as CustomerDetailsRenderer } from './CustomerDetailsRenderer';
export { default as ProductsTableRenderer } from './ProductsTableRenderer';
export { default as ImageRenderer } from './ImageRenderer';
export { default as DividerRenderer } from './DividerRenderer';
export { default as ColumnsRenderer, ColumnsPreview } from './ColumnsRenderer';

/**
 * Renderer registry mapping renderer names to components.
 */
export const RENDERERS = {
	Text: require( './TextRenderer' ).default,
	LabelValue: require( './LabelValueRenderer' ).default,
	Total: require( './TotalRenderer' ).default,
	CompanyDetails: require( './CompanyDetailsRenderer' ).default,
	CustomerDetails: require( './CustomerDetailsRenderer' ).default,
	ProductsTable: require( './ProductsTableRenderer' ).default,
	Image: require( './ImageRenderer' ).default,
	Divider: require( './DividerRenderer' ).default,
	Columns: require( './ColumnsRenderer' ).default,
};

/**
 * Get renderer component by name.
 *
 * @param {string} name Renderer name.
 * @return {Function|null} Renderer component or null.
 */
export function getRenderer( name ) {
	return RENDERERS[ name ] || null;
}
