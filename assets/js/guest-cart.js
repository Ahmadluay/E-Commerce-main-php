(function () {
  "use strict";

  var key = "ecommerce_guest_cart";

  function ready(callback) {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", callback);
      return;
    }

    callback();
  }

  function toInt(value, fallback) {
    var parsed = Number.parseInt(value, 10);
    return Number.isFinite(parsed) ? parsed : fallback;
  }

  function toNumber(value, fallback) {
    var parsed = Number.parseFloat(value);
    return Number.isFinite(parsed) ? parsed : fallback;
  }

  function readCart() {
    try {
      var parsed = JSON.parse(window.localStorage.getItem(key) || "[]");
      return Array.isArray(parsed) ? parsed : [];
    } catch (error) {
      return [];
    }
  }

  function normalizeItems(items) {
    var merged = {};

    items.forEach(function (item) {
      var productId = toInt(item.product_id || item.productId || item.id, 0);
      var quantity = toInt(item.quantity || item.qty, 0);

      if (productId < 1 || quantity < 1) {
        return;
      }

      merged[String(productId)] = (merged[String(productId)] || 0) + quantity;
    });

    return Object.keys(merged).map(function (productId) {
      return {
        product_id: Number(productId),
        quantity: merged[productId]
      };
    });
  }

  function writeCart(items) {
    window.localStorage.setItem(key, JSON.stringify(normalizeItems(items)));
    updateCount();
    updatePayloadFields();
  }

  function clearCart() {
    window.localStorage.removeItem(key);
    updateCount();
    updatePayloadFields();
  }

  function addItem(productId, quantity) {
    var items = readCart();
    var safeProductId = toInt(productId, 0);
    var safeQuantity = Math.max(1, toInt(quantity, 1));
    var found = items.find(function (item) {
      return String(item.product_id || item.productId) === String(safeProductId);
    });

    if (safeProductId < 1) {
      return;
    }

    if (found) {
      found.quantity = toInt(found.quantity, 0) + safeQuantity;
    } else {
      items.push({ product_id: safeProductId, quantity: safeQuantity });
    }

    writeCart(items);
  }

  function removeItem(productId) {
    writeCart(readCart().filter(function (item) {
      return String(item.product_id || item.productId) !== String(productId);
    }));
  }

  function updateQuantity(productId, quantity, maxQuantity) {
    var safeQuantity = Math.max(1, toInt(quantity, 1));

    if (maxQuantity > 0) {
      safeQuantity = Math.min(safeQuantity, maxQuantity);
    }

    writeCart(readCart().map(function (item) {
      if (String(item.product_id || item.productId) === String(productId)) {
        item.quantity = safeQuantity;
      }

      return item;
    }));
  }

  function updateCount() {
    var count = readCart().reduce(function (sum, item) {
      return sum + toInt(item.quantity, 0);
    }, 0);

    document.querySelectorAll("[data-guest-cart-count]").forEach(function (link) {
      link.textContent = count > 0 ? "Cart (" + count + ")" : "Cart";
    });
  }

  function updatePayloadFields() {
    var payload = JSON.stringify(readCart());

    document.querySelectorAll('[name="guest_cart_payload"], [data-guest-cart-payload]').forEach(function (field) {
      field.value = payload;
    });
  }

  function money(value) {
    return "$" + toNumber(value, 0).toFixed(2);
  }

  function appendText(parent, tagName, className, text) {
    var node = document.createElement(tagName);

    if (className) {
      node.className = className;
    }

    node.textContent = text;
    parent.appendChild(node);
    return node;
  }

  function renderSummary(container, subtotal) {
    container.querySelectorAll("[data-guest-cart-summary]").forEach(function (summary) {
      summary.hidden = false;
    });
    container.querySelectorAll("[data-guest-cart-subtotal]").forEach(function (node) {
      node.textContent = money(subtotal);
    });
    container.querySelectorAll("[data-guest-cart-tax]").forEach(function (node) {
      node.textContent = money(0);
    });
    container.querySelectorAll("[data-guest-cart-total]").forEach(function (node) {
      node.textContent = money(subtotal);
    });
  }

  function hideSummary(container) {
    container.querySelectorAll("[data-guest-cart-summary]").forEach(function (summary) {
      summary.hidden = true;
    });
  }

  function initGuestCartPage() {
    var container = document.querySelector("[data-guest-cart-page]");

    if (!container) {
      return;
    }

    var products = {};
    try {
      products = JSON.parse(container.getAttribute("data-products") || "{}");
    } catch (error) {
      products = {};
    }

    var list = container.querySelector("[data-guest-cart-list]");
    var items = readCart();
    var subtotal = 0;

    if (!list) {
      updatePayloadFields();
      return;
    }

    list.innerHTML = "";

    if (items.length === 0) {
      var empty = document.createElement("div");
      empty.className = "empty-state";
      empty.textContent = "Your guest cart is empty.";
      list.appendChild(empty);
      hideSummary(container);
      updatePayloadFields();
      return;
    }

    items.forEach(function (item) {
      var productId = String(item.product_id || item.productId);
      var product = products[productId];

      if (!product) {
        return;
      }

      var quantity = Math.min(toInt(item.quantity, 1), Math.max(1, toInt(product.stock_quantity, 1)));
      var price = toNumber(product.price_value, 0);
      subtotal += price * quantity;

      var row = document.createElement("div");
      row.className = "panel cart-line";

      var image = document.createElement("img");
      image.src = String(product.image_url || "");
      image.alt = "";
      row.appendChild(image);

      var body = document.createElement("div");
      appendText(body, "h3", "", String(product.name || "Product"));
      appendText(body, "p", "price", String(product.price || money(price)));

      var controls = document.createElement("div");
      controls.className = "inline-actions";

      var input = document.createElement("input");
      input.type = "number";
      input.min = "1";
      input.max = String(product.stock_quantity || "");
      input.value = String(quantity);
      input.setAttribute("aria-label", "Quantity for " + String(product.name || "Product"));

      var updateButton = document.createElement("button");
      updateButton.type = "button";
      updateButton.className = "button";
      updateButton.textContent = "Update";
      updateButton.addEventListener("click", function () {
        updateQuantity(productId, input.value, toInt(product.stock_quantity, 0));
        initGuestCartPage();
      });

      var removeButton = document.createElement("button");
      removeButton.type = "button";
      removeButton.className = "button button-danger";
      removeButton.textContent = "Remove";
      removeButton.addEventListener("click", function () {
        removeItem(productId);
        initGuestCartPage();
      });

      controls.append(input, updateButton, removeButton);
      body.appendChild(controls);
      appendText(body, "p", "table-subtext", "Line total: " + money(price * quantity));

      row.appendChild(body);
      list.appendChild(row);
    });

    renderSummary(container, subtotal);
    updatePayloadFields();
  }

  function initAddForms() {
    document.querySelectorAll("[data-cart-form], [data-guest-cart-form]").forEach(function (form) {
      var isGuestForm = form.getAttribute("data-guest") === "1" || form.hasAttribute("data-guest-cart-form");

      if (!isGuestForm) {
        return;
      }

      form.addEventListener("submit", function (event) {
        var product = form.querySelector('[name="product_id"]');
        var quantity = form.querySelector('[name="quantity"]');

        event.preventDefault();
        addItem(product ? product.value : "0", quantity ? quantity.value : "1");
        window.location.href = "cart.php";
      });
    });
  }

  function initClearSignal() {
    if (document.querySelector("[data-clear-guest-cart]")) {
      clearCart();
    }
  }

  ready(function () {
    initClearSignal();
    updateCount();
    initAddForms();
    initGuestCartPage();
    updatePayloadFields();

    document.querySelectorAll("form").forEach(function (form) {
      form.addEventListener("submit", updatePayloadFields);
    });
  });
})();
