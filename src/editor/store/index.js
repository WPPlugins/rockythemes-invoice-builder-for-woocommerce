/**
 * Redux store configuration.
 *
 * @package RockyThemes\WPInvoicePro
 */

import { configureStore } from '@reduxjs/toolkit';
import templateReducer from './templateSlice';

/**
 * Configure the Redux store.
 */
export const store = configureStore( {
    reducer: {
        template: templateReducer,
    },
    middleware: ( getDefaultMiddleware ) =>
        getDefaultMiddleware( {
            serializableCheck: false,
        } ),
} );

export default store;
