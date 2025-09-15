/**
 * Suggestions Tab component.
 */
import { useState } from '@wordpress/element';
import { CheckCircleIcon, PlusIcon } from '@heroicons/react/24/outline';

const SuggestionsTab = ({ suggestions, onApplySuggestion }) => {
    const [applying, setApplying] = useState({});
    
    // Handle applying a suggestion
    const handleApply = async (suggestion) => {
        setApplying(prev => ({ ...prev, [suggestion.from_url]: true }));
        
        await onApplySuggestion(suggestion.from_url, suggestion.to_url);
        
        setApplying(prev => ({ ...prev, [suggestion.from_url]: false }));
    };
    
    // Calculate confidence label and class
    const getConfidenceInfo = (confidence) => {
        let label, className;
        
        if (confidence >= 0.8) {
            label = 'High';
            className = 'bg-green-100 text-green-800';
        } else if (confidence >= 0.5) {
            label = 'Medium';
            className = 'bg-yellow-100 text-yellow-800';
        } else {
            label = 'Low';
            className = 'bg-gray-100 text-gray-800';
        }
        
        return { label, className };
    };
    
    return (
        <div>
            <div className="mb-6">
                <h2 className="text-lg font-medium text-gray-900">Suggested Redirects</h2>
                <p className="mt-1 text-sm text-gray-500">
                    Intelligent suggestions for redirects based on 404 logs and similar content.
                </p>
            </div>
            
            {/* Suggestions List */}
            <div className="bg-white shadow overflow-hidden sm:rounded-lg">
                {suggestions.length === 0 ? (
                    <div className="px-4 py-5 sm:p-6 text-center">
                        <p className="text-sm text-gray-500">
                            No redirect suggestions available. Suggestions are generated based on 404 logs and content similarity.
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y divide-gray-200">
                        {suggestions.map((suggestion, index) => {
                            const { label: confidenceLabel, className: confidenceClass } = getConfidenceInfo(suggestion.confidence);
                            
                            return (
                                <li key={index} className="px-4 py-4 sm:px-6">
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <div className="flex items-center">
                                                <span className="text-sm font-medium text-gray-900">
                                                    {suggestion.from_url}
                                                </span>
                                                <svg className="h-4 w-4 mx-2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                                </svg>
                                                <span className="text-sm text-gray-600">
                                                    {suggestion.to_url}
                                                </span>
                                            </div>
                                            
                                            <div className="mt-1 flex items-center">
                                                <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${confidenceClass}`}>
                                                    {confidenceLabel} confidence
                                                </span>
                                                
                                                {suggestion.reason && (
                                                    <span className="ml-2 text-xs text-gray-500">
                                                        {suggestion.reason}
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                        
                                        <div>
                                            <button
                                                onClick={() => handleApply(suggestion)}
                                                disabled={applying[suggestion.from_url]}
                                                className="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                {applying[suggestion.from_url] ? (
                                                    <>Applying...</>
                                                ) : (
                                                    <>
                                                        <PlusIcon className="-ml-0.5 mr-1 h-4 w-4" />
                                                        Apply
                                                    </>
                                                )}
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </div>
            
            <div className="mt-4 text-sm text-gray-500">
                <p>
                    <strong>How suggestions work:</strong> We analyze your 404 logs and existing content to find potential matches.
                    Suggestions are based on URL similarity, content keywords, and referral patterns.
                </p>
            </div>
        </div>
    );
};

export default SuggestionsTab;
