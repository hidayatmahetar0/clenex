/**
 * Redirect Rules Tab component.
 */
import { useState } from '@wordpress/element';
import { TrashIcon, PlusIcon } from '@heroicons/react/24/outline';

const RedirectRulesTab = ({ rules, onAddRule, onDeleteRule }) => {
    const [fromUrl, setFromUrl] = useState('');
    const [toUrl, setToUrl] = useState('');
    const [isAdding, setIsAdding] = useState(false);
    const [validationError, setValidationError] = useState('');
    
    // Handle form submission
    const handleSubmit = async (e) => {
        e.preventDefault();
        
        // Validate inputs
        if (!fromUrl.trim()) {
            setValidationError('Please enter a URL to redirect from.');
            return;
        }
        
        if (!toUrl.trim()) {
            setValidationError('Please enter a URL to redirect to.');
            return;
        }
        
        // Clear validation error
        setValidationError('');
        
        // Add rule
        setIsAdding(true);
        const success = await onAddRule(fromUrl, toUrl);
        setIsAdding(false);
        
        // Clear form if successful
        if (success) {
            setFromUrl('');
            setToUrl('');
        }
    };
    
    // Handle deleting a rule
    const handleDelete = async (fromUrl) => {
        if (!window.confirm(`Are you sure you want to delete the redirect rule for "${fromUrl}"?`)) {
            return;
        }
        
        await onDeleteRule(fromUrl);
    };
    
    return (
        <div>
            <div className="mb-6">
                <h2 className="text-lg font-medium text-gray-900">Redirect Rules</h2>
                <p className="mt-1 text-sm text-gray-500">
                    Create custom redirect rules to handle specific 404 errors.
                </p>
            </div>
            
            {/* Add Rule Form */}
            <div className="mb-6 bg-gray-50 p-4 rounded-md">
                <h3 className="text-sm font-medium text-gray-900 mb-3">Add New Redirect Rule</h3>
                
                <form onSubmit={handleSubmit}>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label htmlFor="from-url" className="block text-sm font-medium text-gray-700 mb-1">
                                From URL (404 Path)
                            </label>
                            <input
                                type="text"
                                id="from-url"
                                value={fromUrl}
                                onChange={(e) => setFromUrl(e.target.value)}
                                placeholder="/old-page or full URL"
                                className="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md"
                            />
                            <p className="mt-1 text-xs text-gray-500">
                                Example: /old-post-url or /category/old-page
                            </p>
                        </div>
                        
                        <div>
                            <label htmlFor="to-url" className="block text-sm font-medium text-gray-700 mb-1">
                                To URL (Destination)
                            </label>
                            <input
                                type="text"
                                id="to-url"
                                value={toUrl}
                                onChange={(e) => setToUrl(e.target.value)}
                                placeholder="/new-page or https://example.com"
                                className="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md"
                            />
                            <p className="mt-1 text-xs text-gray-500">
                                Example: /new-post-url or https://example.com/page
                            </p>
                        </div>
                    </div>
                    
                    {validationError && (
                        <div className="mb-4 text-sm text-red-600">
                            {validationError}
                        </div>
                    )}
                    
                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={isAdding}
                            className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <PlusIcon className="-ml-1 mr-2 h-5 w-5" />
                            {isAdding ? 'Adding...' : 'Add Redirect Rule'}
                        </button>
                    </div>
                </form>
            </div>
            
            {/* Rules List */}
            <div className="bg-white shadow overflow-hidden sm:rounded-md">
                {rules.length === 0 ? (
                    <div className="px-4 py-5 sm:p-6 text-center">
                        <p className="text-sm text-gray-500">
                            No redirect rules found. Add your first rule above.
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y divide-gray-200">
                        {rules.map((rule, index) => (
                            <li key={index} className="px-4 py-4 sm:px-6">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <div className="flex items-center">
                                            <span className="text-sm font-medium text-gray-900">
                                                {rule.from_url}
                                            </span>
                                            <svg className="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                            </svg>
                                            <span className="text-sm text-gray-600">
                                                {rule.to_url}
                                            </span>
                                        </div>
                                    </div>
                                    <div>
                                        <button
                                            onClick={() => handleDelete(rule.from_url)}
                                            className="inline-flex items-center p-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded text-red-700 bg-white hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                                        >
                                            <TrashIcon className="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
            
            <div className="mt-4 text-sm text-gray-500">
                <p>
                    <strong>Note:</strong> Redirect rules are processed before the global redirect settings. 
                    All redirects use 301 (permanent) status codes for better SEO.
                </p>
            </div>
        </div>
    );
};

export default RedirectRulesTab;
