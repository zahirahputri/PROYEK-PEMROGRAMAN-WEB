(function () {
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return;

  // Judul muncul per kata (animasinya dijalankan CSS)
  document.querySelectorAll("[data-hero]").forEach(function (el) {
    var words = el.textContent.trim().split(/\s+/);
    el.innerHTML = words.map(function (w, i) {
      return '<span class="w kata" style="animation-delay:' + (0.05 + i * 0.08) + 's">' + w + "</span>";
    }).join(" ");
  });

  // Scroll halus: dimuat belakangan, tidak menghalangi halaman
  var s = document.createElement("script");
  s.src = "https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js";
  s.async = true;
  s.onload = function () {
    try {
      var lenis = new Lenis({ duration: 1.1 });
      (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(0);
    } catch (e) {}
  };
  document.head.appendChild(s);
})();