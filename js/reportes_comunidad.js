document.addEventListener("DOMContentLoaded", () => {
  const cards = [...document.querySelectorAll(".tarjeta-reporte, .fila-reporte[data-estado]")];
  if (!cards.length) return;

  const normalize = (value) => String(value || "")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .trim()
    .toLocaleLowerCase("es");
  const search = document.getElementById("buscarReportes") || document.getElementById("buscarMisReportes");
  const typeSelect = document.getElementById("filtroTipo");
  const stateSelect = document.getElementById("filtroEstado");
  const locationSelect = document.getElementById("filtroUbicacion");
  const dateSelect = document.getElementById("ordenarReportes");
  const mineOnly = document.getElementById("soloMisReportes");
  const tabs = [...document.querySelectorAll("[data-filtro-estado]")];
  const emptyMessage = document.createElement("p");
  emptyMessage.setAttribute("role", "status");
  emptyMessage.textContent = "No hay reportes que coincidan con los filtros seleccionados.";
  emptyMessage.hidden = true;
  cards.at(-1)?.parentElement?.appendChild(emptyMessage);
  let activeTabState = "";

  function filterCards() {
    const query = normalize(search?.value);
    const type = normalize(typeSelect?.value);
    const status = normalize(stateSelect?.value);
    const rawLocation = normalize(locationSelect?.value);
    const location = rawLocation === "todas las ubicaciones" ? "" : rawLocation;
    const days = Number(dateSelect?.value || 0);
    const cutoff = days > 0 ? Date.now() / 1000 - days * 86400 : 0;
    let shown = 0;

    cards.forEach((card) => {
      const cardState = normalize(card.dataset.estado);
      const cardType = normalize(card.dataset.tipo);
      const cardLocation = normalize(card.dataset.ubicacion);
      const cardSearch = normalize(card.dataset.busqueda || card.textContent);
      const stateMatches = (selected) => !selected || cardState.includes(selected);
      const activeMatches = stateMatches(activeTabState) && stateMatches(status);
      const dateMatches = !cutoff || Number(card.dataset.creado || 0) >= cutoff;
      const mineMatches = !mineOnly?.checked || card.dataset.mio === "1";
      const matches = activeMatches
        && (!type || cardType.includes(type))
        && (!location || cardLocation.includes(location))
        && (!query || cardSearch.includes(query))
        && dateMatches
        && mineMatches;
      card.hidden = !matches;
      if (matches) shown += 1;
    });

    emptyMessage.hidden = shown > 0;
  }

  tabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      activeTabState = normalize(tab.dataset.filtroEstado);
      tabs.forEach((item) => {
        item.classList.toggle("activo", item === tab);
        item.classList.toggle("active", item === tab);
      });
      filterCards();
    });
  });

  [search, typeSelect, stateSelect, locationSelect, dateSelect, mineOnly].forEach((control) => {
    control?.addEventListener("input", filterCards);
    control?.addEventListener("change", filterCards);
  });

  document.getElementById("ordenMisReportes")?.addEventListener("change", (event) => {
    const mode = event.currentTarget.selectedIndex;
    const container = cards[0]?.parentElement;
    const sorted = [...cards].sort((left, right) => {
      if (mode === 2) return normalize(left.dataset.estado).localeCompare(normalize(right.dataset.estado), "es");
      const leftDate = Number(left.dataset.creado || 0);
      const rightDate = Number(right.dataset.creado || 0);
      return mode === 1 ? leftDate - rightDate : rightDate - leftDate;
    });
    sorted.forEach((card) => container?.appendChild(card));
  });

  document.getElementById("aplicarFiltros")?.addEventListener("click", filterCards);
  document.getElementById("filtroFecha")?.addEventListener("click", (event) => {
    if (!dateSelect) return;
    const availableDays = [30, 7, 365, 0];
    const current = Number(dateSelect.value || 30);
    const next = availableDays[(availableDays.indexOf(current) + 1) % availableDays.length];
    dateSelect.value = String(next);
    const labels = { 30: "Últimos 30 días", 7: "Últimos 7 días", 365: "Último año", 0: "Todas las fechas" };
    const textNode = [...event.currentTarget.childNodes].find((node) => node.nodeType === Node.TEXT_NODE);
    if (textNode) textNode.textContent = `\n                        ${labels[next]}\n                        `;
    filterCards();
  });

  const reportSort = document.getElementById("ordenarReportes");
  reportSort?.addEventListener("change", () => {
    const container = cards[0]?.parentElement;
    const sorted = [...cards].sort((left, right) => Number(right.dataset.creado || 0) - Number(left.dataset.creado || 0));
    sorted.forEach((card) => container?.appendChild(card));
    filterCards();
  });
  document.getElementById("limpiarFiltros")?.addEventListener("click", () => {
    if (search) search.value = "";
    if (typeSelect) typeSelect.value = "";
    if (stateSelect) stateSelect.value = "";
    if (locationSelect) locationSelect.value = "";
    if (dateSelect) dateSelect.value = dateSelect.options[0]?.value || "0";
    if (mineOnly) mineOnly.checked = false;
    activeTabState = "";
    tabs.forEach((item, index) => {
      item.classList.toggle("activo", index === 0);
      item.classList.toggle("active", index === 0);
    });
    filterCards();
  });

  document.getElementById("crearReporte")?.addEventListener("click", () => {
    window.location.href = "crear_reporte.php";
  });
});
