/**
 * Dummy Content Remover API utilities.
 */

import apiFetch from '@wordpress/api-fetch';

// API route
const apiRoute = 'clenex/v1';

/**
 * Fetch potential dummy content.
 * 
 * @param {Object} options Options for the search.
 * @return {Promise} Promise that resolves to the dummy content data.
 */
export async function fetchDummyContent(options = {}) {
    const defaults = {
        post_types: ['post', 'page'],
        min_word_count: 0,
        max_word_count: 50,
        check_titles: true,
        check_content: true,
        check_lorem: true,
        date_before: '',
        include_trashed: false
    };
    
    const params = { ...defaults, ...options };
    const queryString = Object.entries(params)
        .map(([key, value]) => {
            if (Array.isArray(value)) {
                return value.map(v => `${key}[]=${encodeURIComponent(v)}`).join('&');
            }
            return `${key}=${encodeURIComponent(value)}`;
        })
        .join('&');
    
    const path = `/${apiRoute}/dummy-content-remover/content?${queryString}`;
    
    return apiFetch({ path });
}

/**
 * Fetch available post types.
 * 
 * @return {Promise} Promise that resolves to the post types data.
 */
export async function fetchPostTypes() {
    const path = `/${apiRoute}/dummy-content-remover/post-types`;
    
    return apiFetch({ path });
}

/**
 * Delete posts.
 * 
 * @param {Array} postIds Array of post IDs to delete.
 * @param {boolean} forceDelete Whether to bypass trash and delete permanently.
 * @return {Promise} Promise that resolves to the response data.
 */
export async function deletePosts(postIds, forceDelete = false) {
    const path = `/${apiRoute}/dummy-content-remover/delete`;
    
    return apiFetch({
        path,
        method: 'DELETE',
        data: { 
            post_ids: postIds,
            force_delete: forceDelete
        }
    });
}
