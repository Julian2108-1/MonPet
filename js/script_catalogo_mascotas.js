document.addEventListener("DOMContentLoaded", () => {
  const typeButtons = [...document.querySelectorAll(".type-btn")];
  const typeInput = document.getElementById("pet-type-filter");
  const form = document.getElementById("filters-form");
  const clearButton = document.getElementById("clear-filters-btn");
  const minAgeRange = document.getElementById("ageMin");
  const maxAgeRange = document.getElementById("ageRange");
  const minAgeLabel = document.getElementById("age-min-label");
  const maxAgeLabel = document.getElementById("age-max-label");
  const citySelect = document.getElementById("city-filter");
  const sortSelect = document.getElementById("sort");
  const params = new URLSearchParams(window.location.search);

  function selectType(type) {
    typeButtons.forEach((button) => {
      const active = button.dataset.type === type;
      button.classList.toggle("active", active);
      button.setAttribute("aria-pressed", String(active));
    });
    if (typeInput) typeInput.value = type;
  }

  function ageText(years) {
    if (years >= 10) return "10+ años";
    if (years <= 0) return "0 meses";
    return years === 1 ? "1 año" : `${years} años`;
  }

  function updateAgeLabels() {
    if (!minAgeRange || !maxAgeRange) return;
    let minimum = Number(minAgeRange.value);
    let maximum = Number(maxAgeRange.value);
    if (minimum > maximum) {
      if (document.activeElement === minAgeRange) {
        minimum = maximum;
        minAgeRange.value = String(minimum);
      } else {
        maximum = minimum;
        maxAgeRange.value = String(maximum);
      }
    }
    if (minAgeLabel) minAgeLabel.textContent = ageText(minimum);
    if (maxAgeLabel) maxAgeLabel.textContent = ageText(maximum);
  }

  typeButtons.forEach((button) => {
    button.setAttribute("aria-pressed", "false");
    button.addEventListener("click", () => {
      const nextType = typeInput?.value === button.dataset.type ? "" : button.dataset.type;
      selectType(nextType);
    });
  });

  const selectedType = params.get("tipo") || "";
  selectType(["perros", "gatos"].includes(selectedType) ? selectedType : "");
  params.getAll("size[]").forEach((size) => {
    const input = form?.querySelector(`input[name="size[]"][value="${CSS.escape(size)}"]`);
    if (input) input.checked = true;
  });
  if (citySelect && params.has("city")) citySelect.value = params.get("city");
  if (minAgeRange && params.has("edad_min")) minAgeRange.value = params.get("edad_min");
  if (maxAgeRange && params.has("edad_max")) maxAgeRange.value = params.get("edad_max");
  [minAgeRange, maxAgeRange].forEach((range) => range?.addEventListener("input", updateAgeLabels));
  if (sortSelect && params.has("orden")) sortSelect.value = params.get("orden");
  updateAgeLabels();

  clearButton?.addEventListener("click", () => {
    window.location.href = window.location.pathname;
  });

  sortSelect?.addEventListener("change", () => {
    const nextParams = new URLSearchParams(window.location.search);
    nextParams.set("orden", sortSelect.value);
    window.location.search = nextParams.toString();
  });

  // Toda la tarjeta abre la ficha. Los enlaces y botones internos mantienen su acción.
  const petsGrid = document.getElementById("pets-grid");
  petsGrid?.addEventListener("click", (event) => {
    const card = event.target.closest(".pet-card[data-mascota-url]");
    if (!card || !petsGrid.contains(card)) return;
    if (event.target.closest("a, button, input, select, textarea, [data-favorito-mascota]")) return;
    window.location.assign(card.dataset.mascotaUrl);
  });

  petsGrid?.addEventListener("keydown", (event) => {
    const card = event.target.closest(".pet-card[data-mascota-url]");
    if (!card || event.target !== card || !["Enter", " "].includes(event.key)) return;
    event.preventDefault();
    window.location.assign(card.dataset.mascotaUrl);
  });

  document.querySelectorAll(".view-btn").forEach((button) => {
    button.setAttribute("aria-pressed", String(button.classList.contains("active")));
    button.addEventListener("click", () => {
      const listView = button.title.toLowerCase().includes("lista");
      document.querySelectorAll(".view-btn").forEach((item) => {
        const active = item === button;
        item.classList.toggle("active", active);
        item.setAttribute("aria-pressed", String(active));
      });
      document.getElementById("pets-grid")?.classList.toggle("list-view", listView);
    });
  });
});
