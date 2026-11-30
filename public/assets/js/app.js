document.addEventListener("DOMContentLoaded", function () {
    const navToggle = document.querySelector(".nav-toggle");
    const navigation = document.querySelector(".primary-nav");
    if (navToggle && navigation) {
        navToggle.addEventListener("click", function () {
            const expanded = navToggle.getAttribute("aria-expanded") === "true";
            navToggle.setAttribute("aria-expanded", String(!expanded));
            navigation.classList.toggle("is-open", !expanded);
        });
    }

    document.querySelectorAll("[data-validate-form]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
            }
        });
    });

    document.querySelectorAll("[data-confirm]").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    const searchInput = document.querySelector("[data-photographer-search]");
    const resultsBody = document.querySelector("[data-photographer-results]");
    const searchStatus = document.querySelector("[data-search-status]");
    if (searchInput && resultsBody && searchStatus) {
        let timer;
        let controller;

        searchInput.addEventListener("input", function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(async function () {
                if (controller) {
                    controller.abort();
                }
                controller = new AbortController();
                searchStatus.textContent = "Searching…";
                try {
                    const response = await fetch(
                        "?route=api.photographers&search=" + encodeURIComponent(searchInput.value),
                        { headers: { Accept: "application/json" }, signal: controller.signal }
                    );
                    const body = await response.json();
                    if (!response.ok) {
                        throw new Error(body.message || "Search could not be completed.");
                    }
                    renderPhotographers(body.data, resultsBody);
                    searchStatus.textContent = body.meta.count + (body.meta.count === 1 ? " photographer" : " photographers");
                } catch (error) {
                    if (error.name !== "AbortError") {
                        searchStatus.textContent = error.message || "Search could not be completed.";
                    }
                }
            }, 250);
        });
    }
});

function renderPhotographers(photographers, tableBody) {
    tableBody.replaceChildren();
    if (photographers.length === 0) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 5;
        cell.className = "empty-cell";
        cell.textContent = "No photographers matched your search.";
        row.appendChild(cell);
        tableBody.appendChild(row);
        return;
    }

    photographers.forEach(function (photographer) {
        const row = document.createElement("tr");
        appendCell(row, "Photographer", photographer.full_name);
        appendCell(row, "Phone", photographer.phone);
        appendCell(row, "Specialty", photographer.specialty);
        appendCell(row, "Hourly rate", "$" + Number(photographer.hourly_rate).toFixed(2));

        const actionCell = document.createElement("td");
        actionCell.dataset.label = "Actions";
        actionCell.className = "row-actions";
        const editLink = document.createElement("a");
        editLink.className = "row-link";
        editLink.href = "?route=photographers&action=edit&id=" + encodeURIComponent(photographer.photographer_id);
        editLink.textContent = "Edit";
        actionCell.appendChild(editLink);
        const deleteForm = document.createElement("form");
        deleteForm.method = "post";
        deleteForm.action = "?route=photographers&action=delete&id=" + encodeURIComponent(photographer.photographer_id);
        deleteForm.className = "inline-form";
        deleteForm.dataset.confirm = "Delete this photographer?";
        const csrf = document.createElement("input");
        csrf.type = "hidden";
        csrf.name = "csrf";
        csrf.value = document.querySelector('meta[name="csrf-token"]').content;
        const deleteButton = document.createElement("button");
        deleteButton.type = "submit";
        deleteButton.className = "link-danger";
        deleteButton.textContent = "Delete";
        deleteForm.append(csrf, deleteButton);
        deleteForm.addEventListener("submit", function (event) {
            if (!window.confirm(deleteForm.dataset.confirm)) {
                event.preventDefault();
            }
        });
        actionCell.appendChild(deleteForm);
        row.appendChild(actionCell);
        tableBody.appendChild(row);
    });
}

function appendCell(row, label, value) {
    const cell = document.createElement("td");
    cell.dataset.label = label;
    cell.textContent = value;
    row.appendChild(cell);
}
