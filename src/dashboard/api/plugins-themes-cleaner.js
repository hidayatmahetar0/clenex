/**
 * Plugins and Themes Cleaner API utilities.
 */

import apiFetch from '@wordpress/api-fetch';

// API route
const apiRoute = 'clenex/v1';

/**
 * Fetch plugins status.
 * 
 * @return {Promise} Promise that resolves to the plugins status data.
 */
export async function fetchPluginsStatus() {
    const path = `/${apiRoute}/plugins-themes-cleaner/plugins`;
    
    return apiFetch({ path });
}

/**
 * Fetch themes status.
 * 
 * @return {Promise} Promise that resolves to the themes status data.
 */
export async function fetchThemesStatus() {
    const path = `/${apiRoute}/plugins-themes-cleaner/themes`;
    
    return apiFetch({ path });
}

/**
 * Delete a plugin.
 * 
 * @param {string} pluginPath Path to the plugin to delete.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function deletePlugin(pluginPath) {
    const path = `/${apiRoute}/plugins-themes-cleaner/delete-plugin`;
    
    return apiFetch({
        path,
        method: 'DELETE',
        data: { plugin_path: pluginPath }
    });
}

/**
 * Delete a theme.
 * 
 * @param {string} themeSlug Slug of the theme to delete.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function deleteTheme(themeSlug) {
    const path = `/${apiRoute}/plugins-themes-cleaner/delete-theme`;
    
    return apiFetch({
        path,
        method: 'DELETE',
        data: { theme_slug: themeSlug }
    });
}

/**
 * Bulk delete plugins and themes.
 * 
 * @param {Object} options Options for bulk deletion.
 * @param {Array} options.plugins Array of plugin paths to delete.
 * @param {Array} options.themes Array of theme slugs to delete.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function bulkDelete({ plugins = [], themes = [] }) {
    const path = `/${apiRoute}/plugins-themes-cleaner/bulk-delete`;
    
    return apiFetch({
        path,
        method: 'DELETE',
        data: { 
            plugins,
            themes
        }
    });
}
