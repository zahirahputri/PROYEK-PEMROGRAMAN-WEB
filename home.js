window.__homeOK = true; // tanda ke halaman: skrip ini sempat jalan

const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
const BRAND = [0.839, 0.157, 0.224, 1];
const EASE = [0.16, 1, 0.3, 1];

// Motion bersifat opsional: kalau gagal dimuat, dipakai GSAP sebagai gantinya
let M = null;
if (!reduce) {
  try {
    M = await import("https://cdn.jsdelivr.net/npm/motion@11/+esm");
    if (!M.animate || !M.inView || !M.hover || !M.stagger) M = null;
  } catch (e) {
    console.warn("Motion gagal dimuat, pakai GSAP:", e);
  }
}

// Lottie buatan sendiri: garis detak jantung (EKG)
const V = [[-80, 0], [-45, 0], [-32, -14], [-18, 34], [-4, -48], [10, 22], [22, 0], [80, 0]];
const kf = (t, v) => ({ t, s: [v], i: { x: [0.4], y: [1] }, o: { x: [0.6], y: [0] } });
const ecg = {
  v: "5.7.0", fr: 30, ip: 0, op: 90, w: 200, h: 200, nm: "ecg", ddd: 0, assets: [],
  layers: [{
    ddd: 0, ind: 1, ty: 4, nm: "garis", sr: 1, ao: 0, ip: 0, op: 90, st: 0, bm: 0,
    ks: { o: { a: 0, k: 100 }, r: { a: 0, k: 0 }, p: { a: 0, k: [100, 100, 0] }, a: { a: 0, k: [0, 0, 0] }, s: { a: 0, k: [100, 100, 100] } },
    shapes: [{ ty: "gr", it: [
      { ty: "sh", d: 1, ks: { a: 0, k: { i: V.map(() => [0, 0]), o: V.map(() => [0, 0]), v: V, c: false } } },
      { ty: "tm", s: { a: 1, k: [kf(0, 0), kf(55, 0), { t: 90, s: [100] }] }, e: { a: 1, k: [kf(0, 0), kf(50, 100), { t: 90, s: [100] }] }, o: { a: 0, k: 0 }, m: 1 },
      { ty: "st", c: { a: 0, k: BRAND }, o: { a: 0, k: 100 }, w: { a: 0, k: 9 }, lc: 2, lj: 2 },
      { ty: "tr", p: { a: 0, k: [0, 0] }, a: { a: 0, k: [0, 0] }, s: { a: 0, k: [100, 100] }, r: { a: 0, k: 0 }, o: { a: 0, k: 100 }, sk: { a: 0, k: 0 }, sa: { a: 0, k: 0 } }
    ] }]
  }]
};

function splitWords(el, accentLast = 0, hide = false) {
  const words = el.textContent.trim().split(/\s+/);
  el.innerHTML = words.map((w, i) =>
    `<span class="w${i >= words.length - accentLast ? " accent" : ""}">${w}</span>`
  ).join(" ");
  const spans = [...el.querySelectorAll(".w")];
  if (hide) spans.forEach(s => (s.style.opacity = 0));
  return spans;
}

function showAll() {
  document.documentElement.classList.remove("js");
  document.querySelectorAll("[data-count]").forEach(el => (el.textContent = el.dataset.count));
}

if (reduce || typeof gsap === "undefined" || typeof ScrollTrigger === "undefined") {
  showAll();
} else {
  try { init(); } catch (e) { console.error(e); showAll(); }
}

// Animasi masuk: Motion kalau ada, GSAP kalau tidak
function enter(targets, { trigger = null, y = 40, scale = 1, delay = 0, gap = 0.07 } = {}) {
  const els = [...document.querySelectorAll(targets)];
  if (!els.length) return;
  const run = () => {
    if (M) {
      M.animate(els, { opacity: [0, 1], y: [y, 0], scale: [scale, 1] },
        { duration: 0.85, ease: EASE, delay: M.stagger(gap, { startDelay: delay }) });
    } else {
      gsap.fromTo(els, { opacity: 0, y, scale }, { opacity: 1, y: 0, scale: 1, duration: 0.85, ease: "expo.out", delay, stagger: gap });
    }
  };
  if (!trigger) return run();
  if (M) M.inView(trigger, () => { run(); }, { amount: 0.15 });
  else ScrollTrigger.create({ trigger, start: "top 88%", once: true, onEnter: run });
}

function bars(targets, { trigger = null, delay = 0 } = {}) {
  const els = [...document.querySelectorAll(targets)];
  if (!els.length) return;
  const run = () => {
    if (M) M.animate(els, { transform: ["scaleX(0)", "scaleX(1)"] }, { duration: 1.1, ease: EASE, delay: M.stagger(0.06, { startDelay: delay }) });
    else gsap.fromTo(els, { scaleX: 0 }, { scaleX: 1, duration: 1.1, ease: "expo.out", delay, stagger: 0.06, transformOrigin: "left" });
  };
  if (!trigger) return run();
  if (M) M.inView(trigger, () => { run(); }, { amount: 0.15 });
  else ScrollTrigger.create({ trigger, start: "top 88%", once: true, onEnter: run });
}

function init() {
  gsap.registerPlugin(ScrollTrigger);

  // Lenis: scroll halus
  try {
    const lenis = new Lenis({ duration: 1.15, smoothWheel: true });
    lenis.on("scroll", ScrollTrigger.update);
    gsap.ticker.add(t => lenis.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
  } catch (e) { console.warn("Lenis tidak tersedia:", e); }

  // Vanta NET: background hero, warna ikut brand
  let vanta = null;
  const startVanta = () => {
    if (vanta || !window.VANTA || !window.THREE) return;
    try {
      vanta = VANTA.NET({
        el: "#hero-bg", mouseControls: true, touchControls: true, gyroControls: false,
        minHeight: 200, minWidth: 200, scale: 1, scaleMobile: 1,
        color: 0xd62839, backgroundColor: 0xffffff,
        points: innerWidth < 700 ? 6 : 9, maxDistance: 22, spacing: 18, showDots: true
      });
    } catch (e) { console.warn("Vanta gagal:", e); }
  };
  startVanta();
  ScrollTrigger.create({
    trigger: ".hero", start: "top top", end: "bottom top",
    onLeave: () => { vanta && vanta.destroy(); vanta = null; },
    onEnterBack: startVanta
  });

  // Hero: judul per kata
  const heroWords = splitWords(document.getElementById("hero-title"), 2, true);
  if (M) {
    M.animate(heroWords, { opacity: [0, 1], y: [44, 0], filter: ["blur(10px)", "blur(0px)"] },
      { duration: 0.9, ease: EASE, delay: M.stagger(0.09, { startDelay: 0.15 }) });
  } else {
    gsap.fromTo(heroWords, { opacity: 0, y: 44, filter: "blur(10px)" },
      { opacity: 1, y: 0, filter: "blur(0px)", duration: 0.9, ease: "expo.out", delay: 0.15, stagger: 0.09 });
  }
  enter(".hero .reveal", { y: 24, delay: 0.6, gap: 0.12 });
  bars(".hero .bar span", { delay: 1.1 });

  // Angka naik
  document.querySelectorAll("[data-count]").forEach(el => {
    const obj = { v: 0 };
    gsap.to(obj, { v: Number(el.dataset.count), duration: 1.6, delay: 1, ease: "power3.out",
      onUpdate: () => (el.textContent = Math.round(obj.v)) });
  });

  // Judul section: per kata mengikuti scroll
  document.querySelectorAll("[data-split]").forEach(el => {
    const words = splitWords(el);
    gsap.fromTo(words,
      { opacity: 0.12, y: 24, filter: "blur(8px)" },
      { opacity: 1, y: 0, filter: "blur(0px)", ease: "none", stagger: 0.15,
        scrollTrigger: { trigger: el, start: "top 88%", end: "top 40%", scrub: true } });
  });

  // Kartu masuk saat terlihat
  enter(".legend", { trigger: ".legend", y: 16 });
  enter(".stok-card", { trigger: ".stok-grid", y: 48, scale: 0.96 });
  bars(".stok-grid .bar span", { trigger: ".stok-grid", delay: 0.3 });
  enter(".fitur", { trigger: ".fitur-grid", y: 48, scale: 0.96, gap: 0.1 });

  // Hover kartu
  const kartu = [...document.querySelectorAll(".stok-card, .fitur, .hero-card")];
  if (M) {
    M.hover(".stok-card, .fitur, .hero-card", el => {
      M.animate(el, { y: -6, scale: 1.015 }, { type: "spring", stiffness: 260, damping: 18 });
      return () => M.animate(el, { y: 0, scale: 1 }, { type: "spring", stiffness: 260, damping: 22 });
    });
  } else {
    kartu.forEach(el => {
      el.addEventListener("mouseenter", () => gsap.to(el, { y: -6, scale: 1.015, duration: 0.4, ease: "power3.out" }));
      el.addEventListener("mouseleave", () => gsap.to(el, { y: 0, scale: 1, duration: 0.5, ease: "power3.out" }));
    });
  }

  // Lottie di section fitur
  if (window.lottie) {
    document.querySelectorAll(".lottie").forEach((el, i) => {
      const anim = lottie.loadAnimation({
        container: el, renderer: "svg", loop: true, autoplay: false, animationData: ecg
      });
      anim.setSpeed(0.5 + i * 0.08);
      ScrollTrigger.create({
        trigger: el, start: "top bottom", end: "bottom top",
        onToggle: self => (self.isActive ? anim.play() : anim.pause())
      });
    });
  }
}