/* C.O.S.T. shop page — UI only. Cart and prices are handled by PHP + MySQL. */
(function () {
  "use strict";

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var views = ["overview", "menu", "cart"];
  var current = "overview";

  function show(name, scroll) {
    if (views.indexOf(name) < 0) { name = "overview"; }
    current = name;
    $$(".view").forEach(function (v) { v.hidden = v.dataset.view !== name; });
    $$(".tabs a[data-tab]").forEach(function (a) {
      if (a.dataset.tab === name) { a.setAttribute("aria-current", "page"); }
      else { a.removeAttribute("aria-current"); }
    });
    if (scroll !== false) { window.scrollTo({ top: 0 }); }
    updateSticky();
  }

  function route() {
    var h = (location.hash || "#overview").slice(1);
    show(h);
  }

  function updateSticky() {
    var bar = $("#sticky-cart");
    if (!bar) { return; }
    var on = current !== "cart" && !bar.hidden;
    bar.hidden = !on;
  }

  window.addEventListener("hashchange", route);
  route();

  /* category jump links */
  var jumps = $$(".jump a");
  jumps.forEach(function (a) {
    a.addEventListener("click", function (e) {
      e.preventDefault();
      var target = document.getElementById(a.dataset.jump);
      if (target) {
        target.scrollIntoView({ behavior: "smooth", block: "start" });
        jumps.forEach(function (x) { x.classList.toggle("is-active", x === a); });
      }
    });
  });

  /* highlight the visible category while scrolling the menu */
  window.addEventListener("scroll", function () {
    if (current !== "menu" || jumps.length === 0) { return; }
    var active = jumps[0];
    jumps.forEach(function (a) {
      var section = document.getElementById(a.dataset.jump);
      if (section && section.getBoundingClientRect().top < 180) { active = a; }
    });
    jumps.forEach(function (x) { x.classList.toggle("is-active", x === active); });
  }, { passive: true });

  updateSticky();
})();
