/* global finna, VuFind */
finna.scrollableImages = (() => {
    /**
     * Initialize a single scrollable images component.
     * @param {string} id  The ID of the element to initialize scrollable images for.
     */
    function initComponent(id) {
        const element = document.getElementById(id);
        VuFind.observerManager.observe(
            'LazyImages',
            element.querySelectorAll('img[data-src]')
        );
    }
    return {
        initComponent: initComponent
    };
})();
