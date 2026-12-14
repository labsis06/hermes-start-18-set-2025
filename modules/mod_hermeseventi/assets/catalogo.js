document.querySelectorAll('.hermes-catalog').forEach(catalog => {
    const filters = catalog.querySelector('.hermes-filters');
    const grid = catalog.querySelector('.hermes-eventi');
    const events = Array.from(grid.children);
    const results = catalog.querySelector('.hermes-results');
    const noResults = catalog.querySelector('.hermes-no-results');

    function filterEvents() {
        const {tipo, area, data, ora, ordine} = filters.elements;
        const visible = events.filter(event => {
            const item = event.dataset;
            event.hidden = Boolean(
                (tipo.value && item.tipo !== tipo.value) ||
                (area.value && item.area !== area.value) ||
                (data.value && item.data !== data.value) ||
                (ora.value && !item.ora.startsWith(ora.value))
            );
            return !event.hidden;
        });

        const sorted = [...events];
        if (ordine.value !== 'default') {
            const [field, direction] = ordine.value.split('_');
            const sortKey = event => field === 'data'
                ? event.dataset.data + ' ' + event.dataset.ora
                : event.dataset.tipo;
            sorted.sort((a, b) => sortKey(a).localeCompare(sortKey(b), 'it') * (direction === 'asc' ? 1 : -1));
        }
        grid.append(...sorted);

        const count = visible.length;
        results.textContent = count + (count === 1 ? ' evento' : ' eventi');
        noResults.hidden = count > 0;
    }

    filters.addEventListener('change', filterEvents);
    filters.addEventListener('submit', event => event.preventDefault());
    filters.addEventListener('reset', () => requestAnimationFrame(filterEvents));

    const selection = catalog.querySelector('.hermes-selection');
    const selectionCount = selection.querySelector('.hermes-selection-count');
    const selectionLimit = selection.querySelector('.hermes-selection-limit');
    const checkboxes = Array.from(catalog.querySelectorAll('.compare-check'));
    const selected = () => checkboxes.filter(input => input.checked && !input.disabled);
    const comparison = catalog.querySelector('.hermes-comparison');
    const traces = comparison.querySelector('.hermes-comparison-traces');
    const gallery = catalog.querySelector('.hermes-gallery');
    const galleryTitle = gallery.querySelector('.hermes-gallery-title');
    const galleryImage = gallery.querySelector('.hermes-gallery-image');
    const download = gallery.querySelector('[data-download]');
    const previous = gallery.querySelector('[data-previous]');
    const next = gallery.querySelector('[data-next]');
    let galleryLinks = [];
    let galleryIndex = 0;

    function updateSelection(input) {
        const exceededLimit = selected().length > 3;
        if (exceededLimit) input.checked = false;

        const count = selected().length;
        selection.hidden = count === 0;
        selectionCount.textContent = count + ' di 3 selezionate';
        selectionLimit.textContent = exceededLimit ? 'Puoi confrontare fino a 3 immagini.' : '';
    }

    checkboxes.forEach(input => input.addEventListener('change', () => updateSelection(input)));
    selection.querySelector('[data-clear]').addEventListener('click', () => {
        const inputs = selected();
        inputs.forEach(input => { input.checked = false; });
        updateSelection();
        (inputs.find(input => input.checkVisibility()) || filters.elements.tipo).focus();
    });

    function renderComparison(input) {
        const panel = document.createElement('figure');
        panel.className = 'hermes-compare-panel';
        const title = document.createElement('h3');
        title.textContent = input.dataset.title;
        const meta = document.createElement('p');
        meta.textContent = input.dataset.meta;
        const caption = document.createElement('figcaption');
        caption.append(title, meta);

        const viewport = document.createElement('div');
        viewport.className = 'hermes-compare-viewport';
        viewport.tabIndex = 0;
        viewport.setAttribute('role', 'group');
        viewport.setAttribute('aria-label', input.dataset.title);
        const image = new Image();
        image.src = input.dataset.src;
        image.alt = input.dataset.title;
        viewport.append(image);

        const controls = document.createElement('div');
        controls.className = 'hermes-actions hermes-zoom-controls';
        const zoomOut = document.createElement('button');
        const zoomIn = document.createElement('button');
        const reset = document.createElement('button');
        [[zoomOut, '−', 'Riduci'], [zoomIn, '+', 'Ingrandisci'], [reset, 'Ripristina', 'Ripristina zoom']]
            .forEach(([button, text, label]) => {
                button.type = 'button';
                button.className = 'hermes-button hermes-secondary';
                button.textContent = text;
                button.setAttribute('aria-label', label + ' · ' + input.dataset.title);
                controls.append(button);
            });

        const zoomLevels = [100, 125, 150, 200, 300, 400];
        let zoomIndex = 0;
        function applyZoom(index) {
            zoomIndex = index;
            image.style.width = zoomLevels[index] + '%';
            zoomOut.disabled = index === 0;
            reset.disabled = index === 0;
            zoomIn.disabled = index === zoomLevels.length - 1;
            if (index === 0) viewport.scrollTo(0, 0);
        }
        zoomOut.addEventListener('click', () => applyZoom(zoomIndex - 1));
        zoomIn.addEventListener('click', () => applyZoom(zoomIndex + 1));
        reset.addEventListener('click', () => applyZoom(0));
        applyZoom(0);
        panel.append(caption, viewport, controls);
        return panel;
    }

    selection.querySelector('[data-compare]').addEventListener('click', () => {
        traces.replaceChildren(...selected().map(renderComparison));
        comparison.showModal();
    });
    comparison.querySelector('[data-print]').addEventListener('click', () => window.print());

    function showGalleryImage(index) {
        galleryIndex = index;
        const link = galleryLinks[index];
        const image = new Image();
        image.src = link.href;
        image.alt = link.querySelector('img').alt;
        galleryTitle.textContent = image.alt;
        galleryImage.replaceChildren(image);
        download.href = image.src;
        previous.disabled = index === 0;
        next.disabled = index === galleryLinks.length - 1;
    }

    catalog.querySelectorAll('.hermes-waveform-link').forEach(link => {
        const image = link.querySelector('img');
        const input = link.closest('figure').querySelector('.compare-check');

        function markUnavailable() {
            image.hidden = true;
            link.querySelector('.hermes-waveform-empty').hidden = false;
            link.removeAttribute('href');
            link.removeAttribute('aria-label');
            input.checked = false;
            input.disabled = true;
            updateSelection();
        }

        image.addEventListener('error', markUnavailable);
        if (image.complete && !image.naturalWidth) markUnavailable();

        link.addEventListener('click', event => {
            if (image.hidden || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            galleryLinks = Array.from(link.closest('.hermes-waveforms').querySelectorAll('.hermes-waveform-link[href]'));
            showGalleryImage(galleryLinks.indexOf(link));
            gallery.showModal();
        });
    });

    previous.addEventListener('click', () => showGalleryImage(galleryIndex - 1));
    next.addEventListener('click', () => showGalleryImage(galleryIndex + 1));
    updateSelection();
});
