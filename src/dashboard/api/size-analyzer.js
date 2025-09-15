/**
 * External dependencies.
 */
import apiFetch from '@wordpress/api-fetch';

/**
 * Internal dependencies.
 */
const { apiRoute } = window.clenexPluginState;

/**
 * Fetch the site size analysis data.
 * 
 * @param {Object} options Options for the analysis.
 * @param {boolean} options.includeFileTypes Whether to include file type breakdown.
 * @param {boolean} options.includeLargestFiles Whether to include largest files list.
 * @param {boolean} options.includeDuplicateMedia Whether to include duplicate media detection.
 * @param {boolean} options.includeDiskHistory Whether to include disk usage history.
 * @param {boolean} options.includeHostingQuota Whether to include hosting quota information.
 * @param {boolean} options.includeImageOptimization Whether to include image optimization report.
 * @return {Promise} Promise that resolves to the analysis data.
 */
export async function fetchSiteAnalysis({ 
    includeFileTypes = false, 
    includeLargestFiles = false,
    includeDuplicateMedia = false,
    includeDiskHistory = false,
    includeHostingQuota = false,
    includeImageOptimization = false
} = {}) {
    const queryParams = {};
    
    if (includeFileTypes) {
        queryParams.file_types = 'true';
    }
    
    if (includeLargestFiles) {
        queryParams.largest_files = 'true';
    }
    
    if (includeDuplicateMedia) {
        queryParams.duplicate_media = 'true';
    }
    
    if (includeDiskHistory) {
        queryParams.disk_history = 'true';
    }
    
    if (includeHostingQuota) {
        queryParams.hosting_quota = 'true';
    }
    
    if (includeImageOptimization) {
        queryParams.image_optimization = 'true';
    }
    
    // Convert query params to string
    const queryString = Object.keys(queryParams).length > 0 
        ? '?' + Object.entries(queryParams)
            .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(value)}`)
            .join('&')
        : '';
    
    return await apiFetch({
        path: `/${apiRoute}/size-analyzer${queryString}`,
    }).then(
        response => response
    );
}

/**
 * Delete a file from the server.
 * 
 * @param {string} filePath The path to the file to delete (relative to ABSPATH).
 * @return {Promise} Promise that resolves to the deletion result.
 */
export async function deleteFile(filePath) {
    return await apiFetch({
        path: `/${apiRoute}/size-analyzer/delete-file`,
        method: 'DELETE',
        data: { file_path: filePath }
    }).then(
        response => response
    );
}

/**
 * Update the hosting quota.
 * 
 * @param {number} quotaBytes The hosting quota in bytes.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function updateHostingQuota(quotaBytes) {
    const path = `/${apiRoute}/size-analyzer/update-quota`;
    
    return apiFetch({
        path,
        method: 'POST',
        data: { quota_bytes: quotaBytes }
    });
}
