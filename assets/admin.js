(function () {
  var ports = { mysql: 3306, pgsql: 5432, sqlite: 0, sqlsrv: 1433, mongo: 27017 };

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
    input.placeholder = "جستجو و انتخاب…";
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
        out.textContent = json.success ? ("اتصال برقرار شد — " + (json.data.info || "") + " — جدول: " + json.data.tables) : ((json.data && json.data.message) || "اتصال ناموفق");
      });
    });
  });

  document.querySelectorAll(".hamta-db-migrate").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var out = document.querySelector(".hamta-db-migrate-out");
      out.hidden = false;
      out.textContent = "در حال اجرا…";
      post({
        action: "hamta_db_engine_migrate",
        mode: btn.getAttribute("data-mode"),
        dry: btn.getAttribute("data-dry")
      }).then(function (json) {
        out.textContent = JSON.stringify(json.success ? json.data : json.data, null, 2);
      });
    });
  });
})();
