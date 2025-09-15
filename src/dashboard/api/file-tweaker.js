/**
 * File Tweaker API utilities.
 */

import apiFetch from '@wordpress/api-fetch';

// API route
const apiRoute = 'clenex/v1';

/**
 * Fetch .htaccess file content.
 * 
 * @return {Promise} Promise that resolves to the .htaccess data.
 */
export async function fetchHtaccess() {
    const path = `/${apiRoute}/file-tweaker/htaccess`;
    
    return apiFetch({ path });
}

/**
 * Update .htaccess file content.
 * 
 * @param {string} content New content for the .htaccess file.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function updateHtaccess(content) {
    const path = `/${apiRoute}/file-tweaker/htaccess`;
    
    return apiFetch({
        path,
        method: 'PUT',
        data: { content }
    });
}

/**
 * Fetch robots.txt file content.
 * 
 * @return {Promise} Promise that resolves to the robots.txt data.
 */
export async function fetchRobots() {
    const path = `/${apiRoute}/file-tweaker/robots`;
    
    return apiFetch({ path });
}

/**
 * Update robots.txt file content.
 * 
 * @param {string} content New content for the robots.txt file.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function updateRobots(content) {
    const path = `/${apiRoute}/file-tweaker/robots`;
    
    return apiFetch({
        path,
        method: 'PUT',
        data: { content }
    });
}

/**
 * Fetch .htaccess suggestions.
 * 
 * @return {Promise} Promise that resolves to the suggestions data.
 */
export async function fetchHtaccessSuggestions() {
    const path = `/${apiRoute}/file-tweaker/suggestions/htaccess`;
    
    return apiFetch({ path });
}

/**
 * Fetch robots.txt suggestions.
 * 
 * @return {Promise} Promise that resolves to the suggestions data.
 */
export async function fetchRobotsSuggestions() {
    const path = `/${apiRoute}/file-tweaker/suggestions/robots`;
    
    return apiFetch({ path });
}

/**
 * Fetch file backups.
 * 
 * @param {string} type File type ('htaccess' or 'robots').
 * @return {Promise} Promise that resolves to the backups data.
 */
export async function fetchBackups(type) {
    const path = `/${apiRoute}/file-tweaker/backups/${type}`;
    
    return apiFetch({ path });
}

/**
 * Restore from backup.
 * 
 * @param {string} file Backup file name.
 * @param {string} type File type ('htaccess' or 'robots').
 * @return {Promise} Promise that resolves to the response data.
 */
export async function restoreBackup(file, type) {
    const path = `/${apiRoute}/file-tweaker/restore`;
    
    return apiFetch({
        path,
        method: 'POST',
        data: { file, type }
    });
}
