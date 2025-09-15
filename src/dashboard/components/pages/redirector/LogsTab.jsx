/**
 * 404 Logs Tab component.
 */
import { useState } from '@wordpress/element';
import { TrashIcon, PlusIcon, ArrowPathIcon, DocumentDuplicateIcon } from '@heroicons/react/24/outline';

const LogsTab = ({ logs, onClearLogs, onCreateRule }) => {
    const [selectedLog, setSelectedLog] = useState(null);
    const [toUrl, setToUrl] = useState('');
    const [isCreating, setIsCreating] = useState(false);
    
    // Format date
    const formatDate = (dateString) => {
        const date = new Date(dateString);
        return date.toLocaleString();
    };
    
    // Handle creating a redirect rule from a log
    const handleCreateRule = async () => {
        if (!selectedLog || !toUrl.trim()) return;
        
        setIsCreating(true);
        await onCreateRule(selectedLog.url, toUrl);
        setIsCreating(false);
        
        // Reset form
        setSelectedLog(null);
        setToUrl('');
    };
    
    return (
        <div>
            <div className="mb-6">
                <h2 className="text-lg font-medium text-gray-900">404 Error Logs</h2>
                <p className="mt-1 text-sm text-gray-500">
                    View and analyze 404 errors to identify broken links and create redirects.
                </p>
            </div>
            
            {/* Actions */}
            <div className="mb-6 flex justify-between">
                <div>
                    <span className="text-sm text-gray-500">
                        {logs.length} {logs.length === 1 ? 'log entry' : 'log entries'}
                    </span>
                </div>
                
                <button
                    onClick={onClearLogs}
                    className="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-red-700 bg-white hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500"
                >
                    <TrashIcon className="-ml-0.5 mr-2 h-4 w-4" />
                    Clear All Logs
                </button>
            </div>
            
            {/* Create Rule Form (only shown when a log is selected) */}
            {selectedLog && (
                <div className="mb-6 bg-blue-50 p-4 rounded-md">
                    <h3 className="text-sm font-medium text-blue-800 mb-3">Create Redirect for: {selectedLog.url}</h3>
                    
                    <div className="flex items-end space-x-4">
                        <div className="flex-grow">
                            <label htmlFor="to-url" className="block text-sm font-medium text-blue-800 mb-1">
                                Redirect To
                            </label>
                            <input
                                type="text"
                                id="to-url"
                                value={toUrl}
                                onChange={(e) => setToUrl(e.target.value)}
                                placeholder="/new-page or https://example.com"
                                className="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md"
                            />
                        </div>
                        
                        <button
                            onClick={handleCreateRule}
                            disabled={isCreating || !toUrl.trim()}
                            className="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <PlusIcon className="-ml-0.5 mr-2 h-4 w-4" />
                            {isCreating ? 'Creating...' : 'Create Redirect'}
                        </button>
                        
                        <button
                            onClick={() => setSelectedLog(null)}
                            className="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500"
                        >
                            Cancel
                        </button>
                    </div>
                    
                    <div className="mt-2 text-xs text-blue-700">
                        <p>
                            <strong>Referer:</strong> {selectedLog.referer || 'None'}
                        </p>
                        <p>
                            <strong>User Agent:</strong> {selectedLog.user_agent || 'Unknown'}
                        </p>
                        <p>
                            <strong>IP:</strong> {selectedLog.ip || 'Unknown'}
                        </p>
                        <p>
                            <strong>Date:</strong> {formatDate(selectedLog.timestamp)}
                        </p>
                    </div>
                </div>
            )}
            
            {/* Logs Table */}
            <div className="bg-white shadow overflow-hidden border-b border-gray-200 sm:rounded-lg">
                {logs.length === 0 ? (
                    <div className="px-4 py-5 sm:p-6 text-center">
                        <DocumentDuplicateIcon className="mx-auto h-12 w-12 text-gray-400" />
                        <h3 className="mt-2 text-sm font-medium text-gray-900">No 404 logs found</h3>
                        <p className="mt-1 text-sm text-gray-500">
                            404 errors will be logged here when they occur on your site.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        URL
                                    </th>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Referer
                                    </th>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date
                                    </th>
                                    <th scope="col" className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Hits
                                    </th>
                                    <th scope="col" className="relative px-6 py-3">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="bg-white divide-y divide-gray-200">
                                {logs.map((log, index) => (
                                    <tr key={index} className={selectedLog === log ? 'bg-blue-50' : ''}>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            <span className="truncate max-w-xs inline-block" title={log.url}>
                                                {log.url}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <span className="truncate max-w-xs inline-block" title={log.referer || 'None'}>
                                                {log.referer || 'None'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {formatDate(log.timestamp)}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {log.hits || 1}
                                        </td>
                                        <td className="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <button
                                                onClick={() => setSelectedLog(log)}
                                                className="text-blue-600 hover:text-blue-900 mr-4"
                                            >
                                                Create Redirect
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
            
            <div className="mt-4 text-sm text-gray-500">
                <p>
                    <strong>Note:</strong> Logs are automatically pruned based on your settings to prevent database bloat.
                    Create redirects for frequently accessed 404 pages to improve user experience.
                </p>
            </div>
        </div>
    );
};

export default LogsTab;
