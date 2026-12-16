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

    const paginator = element.querySelector('.paginator');
    const buttons = paginator ? paginator.querySelectorAll('.btn') : [];
    if (!buttons.length) {
      return;
    }
    
    const displayImage = element.querySelector('.display-image');
    const pageIndicator = element.querySelector('.page-indicator .current-page');

    buttons.forEach(thumbnail => {
      thumbnail.addEventListener('click', () => {
        if (thumbnail.classList.contains('active')) {
          return;
        }
        const spinner = element.querySelector('.spinner-container');
        if (spinner) {
          spinner.classList.remove('d-none');
        }
        buttons.forEach(btn => btn.classList.remove('active'));
        const largeImage = thumbnail.dataset.large;
        displayImage.setAttribute('src', largeImage);
        displayImage.classList.add('d-none');
        displayImage.onload = () => {
          if (spinner) {
            spinner.classList.add('d-none');
          }
          displayImage.classList.remove('d-none');
        };
        thumbnail.classList.add('active');
        if (pageIndicator) {
          pageIndicator.textContent = parseInt(thumbnail.dataset.index, 10) + 1;
        }
      });
    });
    VuFind.observerManager.createIntersectionObserver(
      'finna-scrollable-paginator-scrollTo',
      (el) => {
        const boundingRect = el.querySelector('.btn.active').getBoundingClientRect();
        el.scrollLeft = boundingRect.left - el.getBoundingClientRect().left;
      },
      [paginator]
    );
  }
  return {
    initComponent: initComponent
  };
})();
