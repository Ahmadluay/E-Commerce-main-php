(function () {
  "use strict";

  function ready(callback) {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", callback);
      return;
    }

    callback();
  }

  function toggleExpanded(button, expanded) {
    button.setAttribute("aria-expanded", expanded ? "true" : "false");
  }

  function initNavigation() {
    document.querySelectorAll("[data-nav-toggle]").forEach(function (button) {
      var targetId = button.getAttribute("data-nav-toggle");
      var target = targetId ? document.getElementById(targetId) : null;

      if (!target) {
        return;
      }

      button.addEventListener("click", function () {
        var isOpen = target.classList.toggle("is-open");
        toggleExpanded(button, isOpen);
      });
    });
  }

  function initDismissibleMessages() {
    document.querySelectorAll("[data-dismiss-alert]").forEach(function (button) {
      button.addEventListener("click", function () {
        var alert = button.closest("[data-alert]");

        if (alert) {
          alert.remove();
        }
      });
    });
  }

  function initConfirmActions() {
    document.querySelectorAll("[data-confirm]").forEach(function (element) {
      element.addEventListener("click", function (event) {
        var message = element.getAttribute("data-confirm") || "Are you sure?";

        if (!window.confirm(message)) {
          event.preventDefault();
        }
      });
    });
  }

  function initQuantityBounds() {
    document.querySelectorAll('input[type="number"][data-quantity-input]').forEach(function (input) {
      input.addEventListener("input", function () {
        var min = Number(input.getAttribute("min") || "1");
        var max = Number(input.getAttribute("max") || "0");
        var value = Number(input.value || min);

        if (value < min) {
          input.value = String(min);
        }

        if (max > 0 && value > max) {
          input.value = String(max);
        }
      });
    });
  }

  function initReturnTargetFields() {
    document.querySelectorAll("[data-current-url-field]").forEach(function (field) {
      field.value = window.location.pathname + window.location.search;
    });
  }

  ready(function () {
    initNavigation();
    initDismissibleMessages();
    initConfirmActions();
    initQuantityBounds();
    initReturnTargetFields();
  });
})();
