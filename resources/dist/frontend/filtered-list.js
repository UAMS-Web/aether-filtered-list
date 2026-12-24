// resources/js/frontend/filter.js
function e(e) {
	return e.trim().toLowerCase().replace(/\s+/g, " ");
}
function t(e, t) {
	return t.query !== "" && !e.search.includes(t.query) ? !1 : t.groups.every((t, n) => t.length === 0 || t.some((t) => (e.groups[n] ?? []).includes(t)));
}
// resources/js/frontend/filtered-list.js
var n = 500;
function r(e = document) {
	for (let t of e.querySelectorAll("[data-filtered-list]:not([data-fl-ready])")) i(t);
}
function i(e) {
	e.setAttribute("data-fl-ready", "");
	for (let t of e.querySelectorAll("[data-fl-card]")) a(t);
	s(e);
}
function a(e) {
	let t = e.querySelector("[data-fl-open]"), n = e.querySelector("[data-fl-dialog]");
	if (t === null || n === null || typeof n.showModal != "function") return;
	t.hidden = !1, e.querySelector("[data-fl-name]")?.setAttribute("hidden", ""), e.querySelector("[data-fl-details]")?.setAttribute("hidden", "");
	let r = n.ownerDocument.getElementById(n.getAttribute("aria-labelledby") ?? "");
	r?.setAttribute("tabindex", "-1"), t.addEventListener("click", () => {
		n.showModal(), (r ?? n).focus();
	}), n.querySelector("[data-fl-close]")?.addEventListener("click", () => {
		n.close();
	}), n.addEventListener("click", (e) => {
		e.target === n && n.close();
	}), n.addEventListener("keydown", (e) => {
		e.key === "Tab" && o(n, e);
	}), n.addEventListener("close", () => {
		t.focus();
	});
}
function o(e, t) {
	let n = [...e.querySelectorAll("a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\"-1\"])")].filter((e) => !e.closest("[hidden]"));
	if (n.length === 0) {
		t.preventDefault();
		return;
	}
	let r = n[0], i = n[n.length - 1], a = e.ownerDocument.activeElement, o = e.contains(a);
	t.shiftKey && (a === r || !o) ? (t.preventDefault(), i.focus()) : t.shiftKey || a !== i && o || (t.preventDefault(), r.focus());
}
function s(n) {
	let r = n.querySelector("[data-fl-filters]");
	if (r === null) return;
	let i = JSON.parse(n.dataset.strings ?? "{}"), a = n.querySelector("[data-fl-status]"), o = n.querySelector("[data-fl-empty]"), s = r.querySelector("[data-fl-search]"), l = [...r.querySelectorAll("[data-fl-group]")], u = [...n.querySelectorAll("[data-fl-card]")], d = u.map((t) => ({
		search: e(t.dataset.search ?? ""),
		groups: l.map((e) => (t.getAttribute(`data-fl-g-${e.dataset.flGroup}`) ?? "").split(" ").filter((e) => e !== ""))
	})), f = () => {
		let n = function(e, n) {
			return e.map((e) => t(e, n));
		}(d, {
			query: e(s?.value ?? ""),
			groups: l.map(c)
		});
		u.forEach((e, t) => {
			e.hidden = !n[t];
		});
		let r = n.filter(Boolean).length;
		a !== null && (a.textContent = function(e, t, n) {
			return (t === n ? e.all : e.showing).replace(":shown", String(t)).replace(":total", String(n));
		}(i, r, u.length)), o !== null && (o.hidden = r > 0);
	}, p;
	s?.addEventListener("input", () => {
		clearTimeout(p), p = setTimeout(f, 500);
	}), r.addEventListener("change", (e) => {
		e.target !== s && f();
	}), r.addEventListener("submit", (e) => {
		e.preventDefault(), clearTimeout(p), f();
	}), r.addEventListener("reset", () => {
		clearTimeout(p), setTimeout(f, 0);
	}), n.querySelector("[data-fl-reset]")?.addEventListener("click", () => {
		r.reset(), s?.focus();
	}), r.hidden = !1;
}
function c(e) {
	let t = e.querySelector("select");
	return t === null ? [...e.querySelectorAll("input[type=\"checkbox\"]:checked")].map((e) => e.value) : t.value === "" ? [] : [t.value];
}
document.readyState === "loading" ? document.addEventListener("DOMContentLoaded", () => r()) : r();
export { n as SEARCH_DELAY, i as init, r as initAll };
