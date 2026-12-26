(function () {
  var ports = { mysql: 3306, pgsql: 5432, sqlite: 0, sqlsrv: 1433, mongo: 27017 };
  var i18n = (window.HamtaDbEngineAdmin && HamtaDbEngineAdmin.i18n) || {};

  function t(key, fallback) {
    return i18n[key] || fallback;
  }

  function norm(s) {
    return String(s || "")
      .replace(/ي/g, "ی")
      .replace(/ك/g, "ک")
      .toLowerCase();
  }

  function enhanceSelect(sel) {
    if (!sel || sel.dataset.hamtaSs === "1") return;
    sel.dataset.hamtaSs = "1";
    var wrap = document.createElement("div");
    wrap.className = "hamta-db-ss";
    var input = document.createElement("input");
    input.type = "search";
    input.placeholder = t("search", "Search…");
    input.value = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : "";
    var list = document.createElement("div");
    list.className = "hamta-db-ss-list";
    sel.parentNode.insertBefore(wrap, sel);
    wrap.appendChild(input);
    wrap.appendChild(list);
    wrap.appendChild(sel);
    sel.style.display = "none";

    function render(q) {
      list.innerHTML = "";
      var nq = norm(q);
      Array.prototype.forEach.call(sel.options, function (opt) {
        if (nq && norm(opt.text).indexOf(nq) === -1 && norm(opt.value).indexOf(nq) === -1) return;
        var btn = document.createElement("button");
        btn.type = "button";
        btn.textContent = opt.text;
        btn.addEventListener("click", function () {
          sel.value = opt.value;
          input.value = opt.text;
          wrap.classList.remove("is-open");
          sel.dispatchEvent(new Event("change"));
        });
        list.appendChild(btn);
      });
    }

    input.addEventListener("focus", function () {
      wrap.classList.add("is-open");
      render(input.value === (sel.options[sel.selectedIndex] || {}).text ? "" : input.value);
    });
    input.addEventListener("input", function () {
      wrap.classList.add("is-open");
      render(input.value);
    });
    document.addEventListener("click", function (e) {
      if (!wrap.contains(e.target)) wrap.classList.remove("is-open");
    });
  }

  document.querySelectorAll("select.hamta-db-select").forEach(enhanceSelect);

  document.querySelectorAll("select.hamta-db-select").forEach(function (sel) {
    sel.addEventListener("change", function () {
      var target = document.getElementById(sel.getAttribute("data-port-target"));
      if (target && ports[sel.value] !== undefined) target.value = ports[sel.value];
    });
  });

  function post(data) {
    var body = new FormData();
    Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    body.append("nonce", HamtaDbEngineAdmin.nonce);
    return fetch(HamtaDbEngineAdmin.ajax, { method: "POST", body: body, credentials: "same-origin" }).then(function (r) { return r.json(); });
  }

  function renderVerify(box, data) {
    if (!box || !data) return;
    var html = '<div class="hamta-db-banner ' + (data.ok ? "is-ok" : "is-bad") + '"><strong>' +
      (data.title || "") + "</strong><p>" + (data.summary || "") + "</p></div><ul class=\"hamta-db-steps\">";
    (data.steps || []).forEach(function (step) {
      html += '<li class="' + (step.ok ? "is-ok" : (step.skip ? "is-skip" : "is-bad")) + '"><strong>' + step.title + "</strong><span>" + step.detail + "</span></li>";
    });
    html += "</ul>";
    box.innerHTML = html;
  }

  document.querySelectorAll(".hamta-db-test").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var which = btn.getAttribute("data-which");
      var pfx = which === "commerce" ? "commerce" : "primary";
      var form = btn.closest("form");
      var out = form.querySelector(".hamta-db-test-out");
      post({
        action: "hamta_db_engine_test",
        which: which,
        engine: form.querySelector('[name="' + pfx + '_engine"]').value,
        host: form.querySelector('[name="' + pfx + '_host"]').value,
        port: form.querySelector('[name="' + pfx + '_port"]').value,
        database: form.querySelector('[name="' + pfx + '_database"]').value,
        username: form.querySelector('[name="' + pfx + '_username"]').value,
        password: form.querySelector('[name="' + pfx + '_password"]').value
      }).then(function (json) {
        out.hidden = false;
        out.textContent = json.success ? t("test_ok", "OK") : t("test_fail", "Failed");
      });
    });
  });

  document.querySelectorAll(".hamta-db-migrate").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var out = document.querySelector(".hamta-db-migrate-out");
      out.hidden = false;
      out.textContent = t("working", "Working…");
      post({
        action: "hamta_db_engine_migrate",
        mode: btn.getAttribute("data-mode"),
        dry: btn.getAttribute("data-dry")
      }).then(function (json) {
        if (!json.success) {
          out.textContent = (json.data && json.data.message) || t("work_fail", "Failed");
          return;
        }
        var data = json.data || {};
        var html = "<p>" + (data.message || "") + "</p>";
        if (data.errors && data.errors.length) {
          html += "<p>" + t("errors", "Errors:") + "</p><ul>";
          data.errors.forEach(function (err) { html += "<li>" + err + "</li>"; });
          html += "</ul>";
        }
        if (data.verify) {
          html += '<div class="hamta-db-verify-out"></div>';
        }
        out.innerHTML = html;
        if (data.verify) renderVerify(out.querySelector(".hamta-db-verify-out"), data.verify);
      });
    });
  });

  var verifyBtn = document.querySelector(".hamta-db-verify");
  if (verifyBtn) {
    verifyBtn.addEventListener("click", function () {
      var box = document.querySelector(".hamta-db-verify-out");
      box.innerHTML = "<p>" + t("checking", "Checking…") + "</p>";
      post({ action: "hamta_db_engine_verify" }).then(function (json) {
        if (!json.success) {
          box.innerHTML = "<p>" + t("verify_fail", "Check failed") + "</p>";
          return;
        }
        renderVerify(box, json.data);
      });
    });
  }

  var rollbackBtn = document.querySelector(".hamta-db-rollback");
  if (rollbackBtn) {
    rollbackBtn.addEventListener("click", function () {
      if (!window.confirm(t("rollback_confirm", "Go back?"))) return;
      post({ action: "hamta_db_engine_rollback" }).then(function (json) {
        var box = document.querySelector(".hamta-db-verify-out");
        var data = json.data || {};
        box.innerHTML = '<div class="hamta-db-banner is-ok"><strong>' + (data.title || t("done", "Done")) + "</strong><p>" + (data.summary || "") + "</p></div>";
      });
    });
  }
})();
