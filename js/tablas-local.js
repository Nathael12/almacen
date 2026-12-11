(() => {
  const pageOptions = [10, 25, 50];

  function makeElement(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
  }

  function initializeTable(table) {
    const host = table.closest('.tabla-local') || table.parentElement;
    host.classList.add('tabla-local');
    table.classList.add('tabla-local-table');

    const toolbar = makeElement('div', 'tabla-local-toolbar');
    const leftControls = makeElement('div', 'tabla-local-controls');
    const searchSelector = table.dataset.searchInput;
    let search = searchSelector ? document.querySelector(searchSelector) : null;

    if (!search) {
      const searchLabel = makeElement('label', 'visually-hidden', 'Buscar en la tabla');
      search = makeElement('input', 'form-control tabla-local-search');
      search.type = 'search';
      search.placeholder = 'Buscar en esta tabla…';
      search.setAttribute('aria-label', 'Buscar en esta tabla');
      searchLabel.htmlFor = `tabla-busqueda-${Math.random().toString(36).slice(2)}`;
      search.id = searchLabel.htmlFor;
      leftControls.append(searchLabel, search);
    } else {
      search.classList.add('tabla-local-search');
    }

    const pageSizeLabel = makeElement('label', 'tabla-local-page-label', 'Filas');
    const pageSize = makeElement('select', 'form-select tabla-local-page-size');
    pageSize.setAttribute('aria-label', 'Filas por página');
    pageOptions.forEach((count) => {
      const option = makeElement('option', '', String(count));
      option.value = String(count);
      pageSize.append(option);
    });
    pageSize.value = '10';
    const perPageText = makeElement('span', 'tabla-local-page-label', 'por página');
    leftControls.append(pageSizeLabel, pageSize, perPageText);
    toolbar.append(leftControls);

    const scroll = makeElement('div', 'tabla-local-scroll');
    table.parentNode.insertBefore(toolbar, table);
    table.parentNode.insertBefore(scroll, table);
    scroll.append(table);

    const footer = makeElement('div', 'tabla-local-footer');
    const summary = makeElement('span', 'tabla-local-summary', '');
    const navigation = makeElement('div', 'tabla-local-navigation');
    const previous = makeElement('button', 'btn btn-sm btn-outline-primary', 'Anterior');
    const next = makeElement('button', 'btn btn-sm btn-outline-primary', 'Siguiente');
    previous.type = next.type = 'button';
    previous.setAttribute('aria-label', 'Página anterior');
    next.setAttribute('aria-label', 'Página siguiente');
    navigation.append(previous, next);
    footer.append(summary, navigation);
    host.append(footer);

    const body = table.tBodies[0];
    if (!body) return;
    const initialRows = Array.from(body.rows);
    const placeholders = initialRows.filter((row) => row.querySelector('td[colspan]'));
    const rows = initialRows.filter((row) => !row.querySelector('td[colspan]'));
    const filterButtons = Array.from(host.querySelectorAll('[data-table-filter]'));
    let activeFilter = 'todos';
    const expiryState = (row) => {
      const value = row.dataset.fechaCaducidad;
      if (!value) return 'vigentes';
      const parts = value.split('-').map(Number);
      if (parts.length !== 3 || parts.some(Number.isNaN)) return 'vigentes';
      const expiry = new Date(parts[0], parts[1] - 1, parts[2]);
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      const days = Math.floor((expiry.getTime() - today.getTime()) / 86400000);
      if (days < 0) return 'vencidos';
      if (days <= 7) return 'por-caducar';
      return 'vigentes';
    };
    const emptySearch = makeElement('tr', 'tabla-local-no-results');
    const emptyCell = makeElement('td', 'text-center py-3', 'No hay coincidencias para la búsqueda.');
    emptyCell.colSpan = table.tHead?.rows[0]?.cells.length || 1;
    emptySearch.append(emptyCell);
    emptySearch.hidden = true;
    body.append(emptySearch);

    let currentPage = 1;
    let currentRows = rows;

    function render() {
      const query = search.value.trim().toLocaleLowerCase('es');
      filterButtons.forEach((button) => {
        const filter = button.dataset.tableFilter;
        const count = filter === 'todos' ? rows.length : rows.filter((row) => expiryState(row) === filter).length;
        const badge = button.querySelector('[data-table-filter-count]');
        if (badge) badge.textContent = String(count);
        const selected = filter === activeFilter;
        button.classList.toggle('active', selected);
        button.setAttribute('aria-pressed', String(selected));
      });
      currentRows = rows.filter((row) => {
        const matchesSearch = row.innerText.toLocaleLowerCase('es').includes(query);
        const matchesFilter = activeFilter === 'todos' || expiryState(row) === activeFilter;
        return matchesSearch && matchesFilter;
      });
      const perPage = Number(pageSize.value) || 10;
      const pageCount = Math.max(1, Math.ceil(currentRows.length / perPage));
      currentPage = Math.min(currentPage, pageCount);
      const startIndex = (currentPage - 1) * perPage;
      const endIndex = Math.min(startIndex + perPage, currentRows.length);

      rows.forEach((row) => { row.hidden = true; });
      currentRows.slice(startIndex, endIndex).forEach((row) => { row.hidden = false; });
      placeholders.forEach((row) => { row.hidden = rows.length > 0; });
      emptySearch.hidden = rows.length === 0 || currentRows.length > 0;

      if (currentRows.length > 0) {
        summary.textContent = `Mostrando ${startIndex + 1}–${endIndex} de ${currentRows.length}`;
      } else if (rows.length > 0) {
        summary.textContent = 'Sin coincidencias';
      } else {
        summary.textContent = '0 registros';
      }
      previous.disabled = currentPage <= 1;
      next.disabled = currentPage >= pageCount;
    }

    search.addEventListener('input', () => { currentPage = 1; render(); });
    pageSize.addEventListener('change', () => { currentPage = 1; render(); });
    filterButtons.forEach((button) => button.addEventListener('click', () => {
      activeFilter = button.dataset.tableFilter;
      currentPage = 1;
      render();
    }));
    previous.addEventListener('click', () => { currentPage -= 1; render(); });
    next.addEventListener('click', () => { currentPage += 1; render(); });
    render();
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table[data-tabla-local]').forEach(initializeTable);
  });
})();
