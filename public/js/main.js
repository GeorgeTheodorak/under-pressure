(function () {
  "use strict";

  var header = document.querySelector(".site-header");
  var toggle = document.querySelector(".nav-toggle");
  var mobileNav = document.querySelector(".nav-mobile");
  var navBackdrop = document.getElementById("nav-mobile-backdrop");

  function closeMobileNav() {
    if (!toggle || !mobileNav) return;
    toggle.setAttribute("aria-expanded", "false");
    toggle.setAttribute("aria-label", "Άνοιγμα μενού");
    mobileNav.classList.remove("is-open");
    mobileNav.setAttribute("aria-hidden", "true");
    document.body.classList.remove("nav-open");
    if (navBackdrop) {
      navBackdrop.classList.remove("is-open");
      navBackdrop.setAttribute("aria-hidden", "true");
    }
  }

  function openMobileNav() {
    if (!toggle || !mobileNav) return;
    toggle.setAttribute("aria-expanded", "true");
    toggle.setAttribute("aria-label", "Κλείσιμο μενού");
    mobileNav.classList.add("is-open");
    mobileNav.setAttribute("aria-hidden", "false");
    document.body.classList.add("nav-open");
    if (navBackdrop) {
      navBackdrop.classList.add("is-open");
      navBackdrop.setAttribute("aria-hidden", "false");
    }
  }

  if (toggle && mobileNav) {
    toggle.addEventListener("click", function () {
      var expanded = toggle.getAttribute("aria-expanded") === "true";
      if (expanded) closeMobileNav();
      else openMobileNav();
    });

    mobileNav.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", closeMobileNav);
    });

    if (navBackdrop) {
      navBackdrop.addEventListener("click", closeMobileNav);
    }
  }

  window.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeMobileNav();
  });

  var scrollThreshold = 24;
  function onScroll() {
    if (!header) return;
    if (window.scrollY > scrollThreshold) header.classList.add("is-scrolled");
    else header.classList.remove("is-scrolled");
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  var revealEls = document.querySelectorAll(".reveal");
  if (revealEls.length && "IntersectionObserver" in window) {
    var io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-visible");
            io.unobserve(entry.target);
          }
        });
      },
      { rootMargin: "0px 0px -8% 0px", threshold: 0.08 }
    );
    revealEls.forEach(function (el) {
      io.observe(el);
    });
  } else {
    revealEls.forEach(function (el) {
      el.classList.add("is-visible");
    });
  }

  var mediaGallery = document.getElementById("media-gallery");
  if (mediaGallery) {
    var tabButtons = mediaGallery.querySelectorAll(".media-gallery-tab[data-tab]");
    var panels = mediaGallery.querySelectorAll(".media-gallery-panel[data-panel]");

    function activateGalleryTab(name) {
      tabButtons.forEach(function (btn) {
        var tab = btn.getAttribute("data-tab");
        var on = tab === name;
        btn.setAttribute("aria-selected", on ? "true" : "false");
        btn.tabIndex = on ? 0 : -1;
        btn.classList.toggle("is-active", on);
      });
      panels.forEach(function (panel) {
        var p = panel.getAttribute("data-panel");
        var on = p === name;
        panel.toggleAttribute("hidden", !on);
        panel.classList.toggle("is-hidden", !on);
      });
    }

    tabButtons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var name = btn.getAttribute("data-tab");
        if (name) activateGalleryTab(name);
      });
    });

    var defaultTab = mediaGallery.getAttribute("data-default-tab") || "photos";
    activateGalleryTab(defaultTab === "videos" ? "videos" : "photos");
  }

  var contactForm = document.getElementById("contact-form");
  if (contactForm) {
    contactForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var email = contactForm.getAttribute("data-email") || "";
      var nameEl = document.getElementById("cf-name");
      var msgEl = document.getElementById("cf-message");
      var name = nameEl ? nameEl.value.trim() : "";
      var msg = msgEl ? msgEl.value.trim() : "";
      var body =
        (name ? "Όνομα: " + name + "\n\n" : "") + (msg || "(κενό μήνυμα)");
      if (email) {
        window.location.href =
          "mailto:" +
          email +
          "?subject=" +
          encodeURIComponent("Under Pressure — επικοινωνία") +
          "&body=" +
          encodeURIComponent(body);
      }
    });
  }
})();
