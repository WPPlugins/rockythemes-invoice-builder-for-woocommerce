/**
 * WordPress webpack configuration.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-scripts/
 */
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const path = require( 'path' );

// Override default entry points
const config = {
    ...defaultConfig,
    entry: {
        'editor/index': path.resolve( __dirname, 'src/editor/index.js' ),
        'preview-only/index': path.resolve( __dirname, 'src/preview-only/index.js' ),
        'doc-viewer/index': path.resolve( __dirname, 'src/doc-viewer/index.js' ),
    },
};

// Ensure output path is set correctly
config.output = {
    ...config.output,
    path: path.resolve( __dirname, 'build' ),
};

module.exports = config;
