document.addEventListener("DOMContentLoaded", () => {
  const themeForm = document.getElementById("themePreferenceForm");
  const themeSelector = document.getElementById("theme");
  const themeReturnTo = document.getElementById("themeReturnTo");
  if (themeForm && themeSelector && themeReturnTo) {
    themeSelector.addEventListener("change", () => {
      themeReturnTo.value =
        themeReturnTo.value.split("#")[0] + window.location.hash;
      themeForm.requestSubmit();
    });
  }

  const confirmationDialog = document.getElementById("confirmationDialog");
  if (
    confirmationDialog &&
    typeof confirmationDialog.showModal === "function"
  ) {
    const message = document.getElementById("confirmationMessage");
    const acceptButton = confirmationDialog.querySelector(
      "[data-confirm-accept]",
    );
    const cancelButton = confirmationDialog.querySelector(
      "[data-confirm-cancel]",
    );
    let pendingForm = null;
    let pendingSubmitter = null;
    let confirmedForm = null;

    document.addEventListener("submit", (event) => {
      const form = event.target;
      if (
        !(form instanceof HTMLFormElement) ||
        !form.hasAttribute("data-confirm")
      ) {
        return;
      }
      if (form === confirmedForm) {
        confirmedForm = null;
        return;
      }

      event.preventDefault();
      pendingForm = form;
      pendingSubmitter = event.submitter || null;
      message.textContent =
        form.dataset.confirm || "Are you sure you want to continue?";
      confirmationDialog.showModal();
    });

    acceptButton.addEventListener("click", () => {
      const form = pendingForm;
      const submitter = pendingSubmitter;
      pendingForm = null;
      pendingSubmitter = null;
      confirmationDialog.close("confirm");

      if (!form || !form.reportValidity()) {
        return;
      }

      confirmedForm = form;
      if (submitter) {
        form.requestSubmit(submitter);
      } else {
        form.requestSubmit();
      }
    });

    cancelButton.addEventListener("click", () =>
      confirmationDialog.close("cancel"),
    );
    confirmationDialog.addEventListener("close", () => {
      pendingForm = null;
      pendingSubmitter = null;
    });
  }

  const filters = document.getElementById("classFilters");
  const results = document.getElementById("classResults");
  const status = document.getElementById("classSearchStatus");
  const queryInput = document.getElementById("classQuery");
  const suggestions = document.getElementById("classSuggestions");

  if (filters && results && status && queryInput && suggestions) {
    let searchTimer;
    let suggestionsTimer;
    let searchRequest = 0;
    let suggestionRequest = 0;
    let activeSuggestion = -1;

    const closeSuggestions = () => {
      suggestionRequest += 1;
      suggestions.hidden = true;
      suggestions.replaceChildren();
      activeSuggestion = -1;
      queryInput.setAttribute("aria-expanded", "false");
      queryInput.removeAttribute("aria-activedescendant");
    };

    const searchClasses = async () => {
      const requestId = ++searchRequest;
      status.textContent = "Searching...";
      const params = new URLSearchParams(new FormData(filters));
      try {
        const response = await fetch(
          `${queryInput.dataset.searchUrl}?${params.toString()}`,
        );
        const data = await response.json();
        if (requestId !== searchRequest) {
          return;
        }
        if (!data.success) {
          throw new Error(data.message || "Search failed.");
        }
        results.innerHTML = data.html;
        status.textContent = `${data.count} class(es) found.`;
      } catch (error) {
        if (requestId !== searchRequest) {
          return;
        }
        results.replaceChildren();
        status.textContent = error.message;
      }
    };

    const selectSuggestion = (option) => {
      queryInput.value = option.dataset.name;
      closeSuggestions();
      queryInput.focus();
      searchClasses();
    };

    const updateActiveSuggestion = (index) => {
      const options = suggestions.querySelectorAll('[role="option"]');
      if (options.length === 0) {
        return;
      }
      activeSuggestion = (index + options.length) % options.length;
      options.forEach((option, optionIndex) => {
        const isActive = optionIndex === activeSuggestion;
        option.setAttribute("aria-selected", String(isActive));
        if (isActive) {
          queryInput.setAttribute("aria-activedescendant", option.id);
          option.scrollIntoView({ block: "nearest" });
        }
      });
    };

    const loadSuggestions = async () => {
      const query = queryInput.value.trim();
      const requestId = ++suggestionRequest;
      if (query.length < 2) {
        closeSuggestions();
        return;
      }

      const params = new URLSearchParams(new FormData(filters));
      params.set("mode", "suggestions");
      try {
        const response = await fetch(
          `${queryInput.dataset.searchUrl}?${params.toString()}`,
        );
        const data = await response.json();
        if (requestId !== suggestionRequest) {
          return;
        }
        if (!data.success) {
          throw new Error(data.message || "Unable to load class suggestions.");
        }

        suggestions.replaceChildren();
        data.suggestions.forEach((suggestion, index) => {
          const option = document.createElement("li");
          option.id = `class-suggestion-${index}`;
          option.dataset.name = suggestion.name;
          option.setAttribute("role", "option");
          option.setAttribute("aria-selected", "false");
          option.textContent = `${suggestion.name} - ${suggestion.category}`;
          suggestions.appendChild(option);
        });
        suggestions.hidden = data.suggestions.length === 0;
        queryInput.setAttribute("aria-expanded", String(!suggestions.hidden));
      } catch (error) {
        if (requestId === suggestionRequest) {
          closeSuggestions();
          status.textContent =
            error.message || "Unable to load class suggestions.";
        }
      }
    };

    const scheduleSuggestions = () => {
      clearTimeout(suggestionsTimer);
      suggestionsTimer = setTimeout(loadSuggestions, 200);
    };

    filters.addEventListener("submit", (event) => {
      event.preventDefault();
      searchClasses();
    });
    filters.addEventListener("input", (event) => {
      if (event.target === queryInput) {
        closeSuggestions();
        scheduleSuggestions();
      }
      clearTimeout(searchTimer);
      searchTimer = setTimeout(searchClasses, 250);
    });
    filters.addEventListener("change", () => {
      searchClasses();
      closeSuggestions();
      scheduleSuggestions();
    });
    filters.addEventListener("reset", () => {
      setTimeout(() => {
        closeSuggestions();
        searchClasses();
      }, 0);
    });
    queryInput.addEventListener("keydown", (event) => {
      if (event.key === "ArrowDown" && !suggestions.hidden) {
        event.preventDefault();
        updateActiveSuggestion(activeSuggestion + 1);
      } else if (event.key === "ArrowUp" && !suggestions.hidden) {
        event.preventDefault();
        const optionCount =
          suggestions.querySelectorAll('[role="option"]').length;
        updateActiveSuggestion(
          activeSuggestion < 0 ? optionCount - 1 : activeSuggestion - 1,
        );
      } else if (
        event.key === "Enter" &&
        activeSuggestion >= 0 &&
        !suggestions.hidden
      ) {
        event.preventDefault();
        const option =
          suggestions.querySelectorAll('[role="option"]')[activeSuggestion];
        selectSuggestion(option);
      } else if (event.key === "Escape") {
        closeSuggestions();
      }
    });
    suggestions.addEventListener("click", (event) => {
      const option = event.target.closest('[role="option"]');
      if (option) {
        selectSuggestion(option);
      }
    });
    document.addEventListener("pointerdown", (event) => {
      if (!queryInput.parentElement.contains(event.target)) {
        closeSuggestions();
      }
    });
  }

  const scheduleSelect = document.getElementById("schedule_id");
  const capacityStatus = document.getElementById("capacityStatus");
  const bookingSubmit = document.getElementById("bookingSubmit");
  if (scheduleSelect && capacityStatus && bookingSubmit) {
    scheduleSelect.addEventListener("change", () => {
      const scheduleId = scheduleSelect.value;
      bookingSubmit.disabled = true;
      if (!scheduleId) {
        capacityStatus.className = "alert alert-secondary";
        capacityStatus.textContent = "Select a schedule to check availability.";
        return;
      }

      capacityStatus.className = "alert alert-info";
      capacityStatus.textContent = "Checking availability...";
      const capacityUrl = scheduleSelect.dataset.capacityUrl;
      if (!capacityUrl) {
        capacityStatus.className = "alert alert-danger";
        capacityStatus.textContent = "Capacity checks are unavailable right now.";
        return;
      }

      fetch(`${capacityUrl}?schedule_id=${encodeURIComponent(scheduleId)}`)
        .then((response) => response.json())
        .then((data) => {
          if (!data.success) {
            throw new Error(data.message || "Capacity check failed.");
          }
          const schedule = data.schedule;
          capacityStatus.className = schedule.is_full
            ? "alert alert-danger"
            : "alert alert-success";
          capacityStatus.textContent = schedule.is_full
            ? "This class is full."
            : `${schedule.remaining} space(s) remaining.`;
          bookingSubmit.disabled = schedule.is_full;
        })
        .catch((error) => {
          capacityStatus.className = "alert alert-danger";
          capacityStatus.textContent = error.message;
        });
    });
  }
});
