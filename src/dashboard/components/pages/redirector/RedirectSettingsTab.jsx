/**
 * Redirect Settings Tab component.
 */
import { useState, useEffect, useCallback } from '@wordpress/element';
import toast from 'react-hot-toast';
import { HomeIcon, LinkIcon, DocumentTextIcon, PlusIcon, XMarkIcon } from '@heroicons/react/24/outline';

const RedirectSettingsTab = ({ settings, onUpdateSettings }) => {
    const [formSettings, setFormSettings] = useState({...settings});
    const [isSaving, setIsSaving] = useState(false);
    const [newPattern, setNewPattern] = useState('');
    
    // Update form settings when props change
    useEffect(() => {
        setFormSettings({...settings});
    }, [settings]);
    
    // Debounced save function to prevent excessive API calls
    const debouncedSave = useCallback(
        (() => {
            let timeout = null;
            return (formData) => {
                if (timeout) clearTimeout(timeout);
                setIsSaving(true);
                timeout = setTimeout(() => {
                    onUpdateSettings(formData)
                        .then(() => {
                            setIsSaving(false);
                        })
                        .catch(() => {
                            setIsSaving(false);
                        });
                }, 500);
            };
        })(),
        [onUpdateSettings]
    );
    
    // Handle form submission
    const handleSubmit = async (e) => {
        e.preventDefault();
        
        setIsSaving(true);
        try {
            const success = await onUpdateSettings(formSettings);
            if (success) {
                // Success already handled by parent component
                // The settings are already updated in the UI
            }
        } catch (error) {
            console.error('Error updating settings:', error);
            // Show error message to user
            alert('Failed to update settings. Please try again.');
        } finally {
            setIsSaving(false);
        }
    };
    
    // Handle input change
    const handleChange = (e) => {
        const { name, value, type, checked } = e.target;
        
        // Update local state immediately for responsive UI
        const newSettings = {
            ...formSettings,
            [name]: type === 'checkbox' ? checked : value
        };
        
        setFormSettings(newSettings);
        
        // Special handling for interdependent settings
        if (name === 'redirect_mode' && value !== 'custom_url') {
            // If changing away from custom_url, we don't need to auto-save yet
            return;
        }
        
        // Auto-save settings changes (debounced)
        if (name !== 'custom_url' || (name === 'custom_url' && formSettings.redirect_mode === 'custom_url')) {
            debouncedSave(newSettings);
        }
    };
    
    // Handle adding exclude pattern
    const handleAddPattern = () => {
        if (!newPattern.trim()) return;
        
        setFormSettings(prev => ({
            ...prev,
            exclude_patterns: [...prev.exclude_patterns, newPattern.trim()]
        }));
        
        setNewPattern('');
    };
    
    // Handle removing exclude pattern
    const handleRemovePattern = (index) => {
        setFormSettings(prev => ({
            ...prev,
            exclude_patterns: prev.exclude_patterns.filter((_, i) => i !== index)
        }));
    };
    
    return (
        <div>
            <div className="mb-6">
                <h2 className="text-lg font-medium text-gray-900">Redirect Settings</h2>
                <p className="mt-1 text-sm text-gray-500">
                    Configure how 404 errors are handled globally.
                </p>
            </div>
            
            <form onSubmit={handleSubmit} className="space-y-6">
                {/* Redirect Mode */}
                <div>
                    <label className="text-base font-medium text-gray-900">Redirect Mode</label>
                    <p className="text-sm text-gray-500">
                        Choose how to handle 404 errors that don't match any specific redirect rules.
                    </p>
                    
                    <div className="mt-4 space-y-4">
                        <div className="flex items-center">
                            <input
                                id="redirect-mode-homepage"
                                name="redirect_mode"
                                type="radio"
                                value="homepage"
                                checked={formSettings.redirect_mode === 'homepage'}
                                onChange={handleChange}
                                className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300"
                            />
                            <label htmlFor="redirect-mode-homepage" className="ml-3 flex items-center text-sm font-medium text-gray-700">
                                <HomeIcon className="h-5 w-5 mr-2 text-gray-400" />
                                Redirect to Homepage
                            </label>
                        </div>
                        
                        <div className="flex items-center">
                            <input
                                id="redirect-mode-custom-url"
                                name="redirect_mode"
                                type="radio"
                                value="custom_url"
                                checked={formSettings.redirect_mode === 'custom_url'}
                                onChange={handleChange}
                                className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300"
                            />
                            <label htmlFor="redirect-mode-custom-url" className="ml-3 flex items-center text-sm font-medium text-gray-700">
                                <LinkIcon className="h-5 w-5 mr-2 text-gray-400" />
                                Redirect to Custom URL
                            </label>
                        </div>
                        
                        <div className="flex items-center">
                            <input
                                id="redirect-mode-custom-404"
                                name="redirect_mode"
                                type="radio"
                                value="custom_404"
                                checked={formSettings.redirect_mode === 'custom_404'}
                                onChange={handleChange}
                                className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300"
                            />
                            <label htmlFor="redirect-mode-custom-404" className="ml-3 flex items-center text-sm font-medium text-gray-700">
                                <DocumentTextIcon className="h-5 w-5 mr-2 text-gray-400" />
                                Show Standard 404 Page
                            </label>
                        </div>
                    </div>
                </div>
                
                {/* Custom URL (only shown if custom_url mode is selected) */}
                {formSettings.redirect_mode === 'custom_url' && (
                    <div>
                        <label htmlFor="custom-url" className="block text-sm font-medium text-gray-700">
                            Custom URL
                        </label>
                        <div className="mt-1">
                            <input
                                type="text"
                                name="custom_url"
                                id="custom-url"
                                value={formSettings.custom_url}
                                onChange={handleChange}
                                placeholder="https://example.com/page or /contact"
                                className="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md"
                            />
                        </div>
                        <p className="mt-1 text-sm text-gray-500">
                            Enter a full URL (https://example.com) or a relative path (/contact).
                        </p>
                    </div>
                )}
                
                {/* Auto Redirect Toggle */}
                <div className="relative flex items-start">
                    <div className="flex items-center h-5">
                        <input
                            id="auto-redirect"
                            name="auto_redirect"
                            type="checkbox"
                            checked={formSettings.auto_redirect}
                            onChange={handleChange}
                            className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                        />
                    </div>
                    <div className="ml-3 text-sm">
                        <label htmlFor="auto-redirect" className="font-medium text-gray-700">
                            Enable Auto-Redirect
                        </label>
                        <p className="text-gray-500">
                            Automatically redirect 404 errors according to the selected mode.
                        </p>
                    </div>
                </div>
                
                {/* Log 404s Toggle */}
                <div className="relative flex items-start">
                    <div className="flex items-center h-5">
                        <input
                            id="log-404s"
                            name="log_404s"
                            type="checkbox"
                            checked={formSettings.log_404s}
                            onChange={handleChange}
                            className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                        />
                    </div>
                    <div className="ml-3 text-sm">
                        <label htmlFor="log-404s" className="font-medium text-gray-700">
                            Log 404 Errors
                        </label>
                        <p className="text-gray-500">
                            Keep a log of 404 errors to help identify broken links.
                        </p>
                    </div>
                </div>
                
                {/* Max Logs */}
                {formSettings.log_404s && (
                    <div>
                        <label htmlFor="max-logs" className="block text-sm font-medium text-gray-700">
                            Maximum Logs to Keep
                        </label>
                        <div className="mt-1">
                            <input
                                type="number"
                                name="max_logs"
                                id="max-logs"
                                min="10"
                                max="1000"
                                value={formSettings.max_logs}
                                onChange={handleChange}
                                className="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md"
                            />
                        </div>
                        <p className="mt-1 text-sm text-gray-500">
                            Limit the number of 404 log entries to prevent database bloat.
                        </p>
                    </div>
                )}
                
                {/* Exclude Patterns */}
                <div>
                    <label className="block text-sm font-medium text-gray-700">
                        Exclude Patterns
                    </label>
                    <p className="mt-1 text-sm text-gray-500">
                        URLs matching these patterns will be ignored (uses regex).
                    </p>
                    
                    <div className="mt-2">
                        <div className="flex">
                            <input
                                type="text"
                                value={newPattern}
                                onChange={(e) => setNewPattern(e.target.value)}
                                placeholder="/wp-content/.*\.jpg$ or /api/.*"
                                className="shadow-sm focus:ring-blue-500 focus:border-blue-500 block w-full sm:text-sm border-gray-300 rounded-md rounded-r-none"
                            />
                            <button
                                type="button"
                                onClick={handleAddPattern}
                                className="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-r-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                            >
                                <PlusIcon className="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                    
                    <div className="mt-2 space-y-2">
                        {formSettings.exclude_patterns.map((pattern, index) => (
                            <div key={index} className="flex items-center justify-between bg-gray-50 px-3 py-2 rounded-md">
                                <code className="text-xs text-gray-800">{pattern}</code>
                                <button
                                    type="button"
                                    onClick={() => handleRemovePattern(index)}
                                    className="text-gray-400 hover:text-red-500"
                                >
                                    <XMarkIcon className="h-4 w-4" />
                                </button>
                            </div>
                        ))}
                        
                        {formSettings.exclude_patterns.length === 0 && (
                            <p className="text-xs text-gray-500 italic">
                                No exclude patterns added. Common files like images and assets are excluded by default.
                            </p>
                        )}
                    </div>
                </div>
                
                {/* Submit Button */}
                <div className="flex justify-end">
                    <div className="flex items-center">
                        {isSaving && (
                            <span className="text-sm text-gray-500 mr-3">
                                <span className="inline-block animate-spin rounded-full h-4 w-4 border-t-2 border-b-2 border-blue-500 mr-1"></span>
                                Auto-saving...
                            </span>
                        )}
                        <button
                            type="submit"
                            disabled={isSaving}
                            className="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {isSaving ? 'Saving...' : 'Save All Settings'}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    );
};

export default RedirectSettingsTab;
