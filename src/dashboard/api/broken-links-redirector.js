/**
 * Broken Links Redirector API utilities.
 */

import apiFetch from '@wordpress/api-fetch';

// API route
const apiRoute = 'clenex/v1';

/**
 * Fetch redirect rules.
 * 
 * @return {Promise} Promise that resolves to the redirect rules data.
 */
export async function fetchRedirectRules() {
    const path = `/${apiRoute}/broken-links/rules`;
    
    return apiFetch({ path });
}

/**
 * Add or update a redirect rule.
 * 
 * @param {string} fromUrl URL to redirect from.
 * @param {string} toUrl URL to redirect to.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function addRedirectRule(fromUrl, toUrl) {
    const path = `/${apiRoute}/broken-links/rules`;
    
    return apiFetch({
        path,
        method: 'POST',
        data: { 
            from_url: fromUrl,
            to_url: toUrl
        }
    });
}

/**
 * Delete a redirect rule.
 * 
 * @param {string} fromUrl URL to delete the rule for.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function deleteRedirectRule(fromUrl) {
    const path = `/${apiRoute}/broken-links/rules/delete`;
    
    return apiFetch({
        path,
        method: 'POST',
        data: {
            from_url: fromUrl
        }
    });
}

/**
 * Fetch redirect settings.
 * 
 * @return {Promise} Promise that resolves to the settings data.
 */
export async function fetchRedirectSettings() {
    const path = `/${apiRoute}/broken-links/settings`;
    
    return apiFetch({ path });
}

/**
 * Update redirect settings.
 * 
 * @param {Object} settings Settings to update.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function updateRedirectSettings(settings) {
    const path = `/${apiRoute}/broken-links/settings`;
    
    return apiFetch({
        path,
        method: 'PUT',
        data: settings
    });
}

/**
 * Fetch 404 logs.
 * 
 * @param {number} limit Optional. Number of logs to return (0 for all).
 * @return {Promise} Promise that resolves to the logs data.
 */
export async function fetch404Logs(limit = 0) {
    const path = `/${apiRoute}/broken-links/logs?limit=${limit}`;
    
    return apiFetch({ path });
}

/**
 * Clear 404 logs.
 * 
 * @return {Promise} Promise that resolves to the response data.
 */
export async function clear404Logs() {
    const path = `/${apiRoute}/broken-links/logs`;
    
    return apiFetch({
        path,
        method: 'DELETE'
    });
}

/**
 * Fetch suggested redirects.
 * 
 * @param {number} limit Optional. Number of suggestions to return.
 * @return {Promise} Promise that resolves to the suggestions data.
 */
export async function fetchSuggestedRedirects(limit = 10) {
    const path = `/${apiRoute}/broken-links/suggestions?limit=${limit}`;
    
    return apiFetch({ path });
}
