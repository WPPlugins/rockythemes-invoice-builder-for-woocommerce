/**
 * Theme hook for managing Light/Dark/System mode.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { useState, useEffect, useCallback } from '@wordpress/element';

const THEME_STORAGE_KEY = 'wpinvoice-editor-theme';

/**
 * Available theme modes.
 */
export const THEME_MODES = {
    LIGHT: 'light',
    DARK: 'dark',
    SYSTEM: 'system',
};

/**
 * Get the system preferred color scheme.
 *
 * @return {string} 'light' or 'dark'.
 */
const getSystemTheme = () => {
    if ( typeof window !== 'undefined' && window.matchMedia ) {
        return window.matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
    }
    return 'dark';
};

/**
 * Get the stored theme preference from localStorage.
 *
 * @return {string} Theme mode.
 */
const getStoredTheme = () => {
    if ( typeof window !== 'undefined' && window.localStorage ) {
        return window.localStorage.getItem( THEME_STORAGE_KEY ) || THEME_MODES.DARK;
    }
    return THEME_MODES.DARK;
};

/**
 * Store theme preference in localStorage.
 *
 * @param {string} theme Theme mode.
 */
const storeTheme = ( theme ) => {
    if ( typeof window !== 'undefined' && window.localStorage ) {
        window.localStorage.setItem( THEME_STORAGE_KEY, theme );
    }
};

/**
 * Theme hook.
 *
 * @return {Object} Theme state and handlers.
 */
export default function useTheme() {
    const [ themeMode, setThemeMode ] = useState( getStoredTheme );
    const [ resolvedTheme, setResolvedTheme ] = useState( () => {
        const stored = getStoredTheme();
        return stored === THEME_MODES.SYSTEM ? getSystemTheme() : stored;
    } );

    /**
     * Update resolved theme based on mode.
     */
    const updateResolvedTheme = useCallback( ( mode ) => {
        const resolved = mode === THEME_MODES.SYSTEM ? getSystemTheme() : mode;
        setResolvedTheme( resolved );
    }, [] );

    /**
     * Change theme mode.
     *
     * @param {string} newMode New theme mode.
     */
    const changeTheme = useCallback( ( newMode ) => {
        setThemeMode( newMode );
        storeTheme( newMode );
        updateResolvedTheme( newMode );
    }, [ updateResolvedTheme ] );

    /**
     * Cycle through themes: Dark -> Light -> System -> Dark.
     */
    const cycleTheme = useCallback( () => {
        const modes = [ THEME_MODES.DARK, THEME_MODES.LIGHT, THEME_MODES.SYSTEM ];
        const currentIndex = modes.indexOf( themeMode );
        const nextIndex = ( currentIndex + 1 ) % modes.length;
        changeTheme( modes[ nextIndex ] );
    }, [ themeMode, changeTheme ] );

    // Listen for system theme changes
    useEffect( () => {
        if ( typeof window === 'undefined' || ! window.matchMedia ) {
            return;
        }

        const mediaQuery = window.matchMedia( '(prefers-color-scheme: dark)' );

        const handleChange = () => {
            if ( themeMode === THEME_MODES.SYSTEM ) {
                updateResolvedTheme( THEME_MODES.SYSTEM );
            }
        };

        // Modern browsers
        if ( mediaQuery.addEventListener ) {
            mediaQuery.addEventListener( 'change', handleChange );
        } else {
            // Fallback for older browsers
            mediaQuery.addListener( handleChange );
        }

        return () => {
            if ( mediaQuery.removeEventListener ) {
                mediaQuery.removeEventListener( 'change', handleChange );
            } else {
                mediaQuery.removeListener( handleChange );
            }
        };
    }, [ themeMode, updateResolvedTheme ] );

    // Apply theme on mount
    useEffect( () => {
        updateResolvedTheme( themeMode );
    }, [] );

    return {
        themeMode,
        resolvedTheme,
        changeTheme,
        cycleTheme,
        isLight: resolvedTheme === 'light',
        isDark: resolvedTheme === 'dark',
        isSystem: themeMode === THEME_MODES.SYSTEM,
    };
}
