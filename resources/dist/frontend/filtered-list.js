// resources/js/frontend/filter.js
function e(e) {
	return e.trim().toLowerCase().replace(/\s+/g, " ");
}
function t(e, t) {
	return t.query !== "" && !e.search.includes(t.query) ? !1 : t.groups.every((t, n) => t.length === 0 || t.some((t) => (e.groups[n] ?? []).includes(t)));
}
var n = new Intl.Collator(void 0, {
	numeric: !0,
	sensitivity: "base"
});
function r(e, t) {
	let r = t ? 1 : -1;
	return e.map((e, t) => ({
		text: e.trim(),
		position: t
	})).sort((e, t) => r * n.compare(e.text, t.text) || e.position - t.position).map((e) => e.position);
}
// resources/js/frontend/filtered-list.js
var i = 500, a = "a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\"-1\"])";
function o(e = document) {
	for (let t of e.querySelectorAll("[data-filtered-list]:not([data-fl-ready])")) s(t);
}
function s(e) {
	e.setAttribute("data-fl-ready", "");
	for (let t of e.querySelectorAll("[data-fl-card]")) u(t);
	f(e);
	let t = e.querySelector("[data-fl-table]");
	t && l(t);
}
var c = [
	["none", "M8 9l4-4 4 4M16 15l-4 4-4-4"],
	["ascending", "M8 14l4-4 4 4"],
	["descending", "M16 10l-4 4-4-4"]
];
function l(e) {
	let t = e.tBodies[0], n = [...e.querySelectorAll("thead [data-fl-sort]")];
	for (let i of n) {
		let a = Number.parseInt(i.dataset.flSort ?? "", 10), o = e.ownerDocument.createElement("button");
		o.type = "button", o.className = "uamsweb-filtered-list__sort", o.append(...i.childNodes);
		for (let [e, t] of c) o.insertAdjacentHTML("beforeend", `<svg class="uamsweb-filtered-list__sort-icon uamsweb-filtered-list__sort-icon--${e}" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="${t}"/></svg>`);
		i.append(o), o.addEventListener("click", () => {
			let e = i.getAttribute("aria-sort") !== "ascending", o = [...t.rows], s = r(o.map((e) => e.cells[a]?.textContent ?? ""), e);
			for (let e of s) t.append(o[e]);
			for (let e of n) e.removeAttribute("aria-sort");
			i.setAttribute("aria-sort", e ? "ascending" : "descending");
		});
	}
}
function u(e) {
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
		e.key === "Tab" && d(n, e);
	}), n.addEventListener("close", () => {
		t.focus();
	});
}
function d(e, t) {
	let n = [...e.querySelectorAll(a)].filter((e) => !e.closest("[hidden]"));
	if (n.length === 0) {
		t.preventDefault();
		return;
	}
	let r = n[0], i = n[n.length - 1], o = e.ownerDocument.activeElement, s = e.contains(o);
	t.shiftKey && (o === r || !s) ? (t.preventDefault(), i.focus()) : t.shiftKey || o !== i && s || (t.preventDefault(), r.focus());
}
function f(n) {
	let r = n.querySelector("[data-fl-filters]");
	if (r === null) return;
	let i = JSON.parse(n.dataset.strings ?? "{}"), a = n.querySelector("[data-fl-status]"), o = n.querySelector("[data-fl-empty]"), s = r.querySelector("[data-fl-search]"), c = [...r.querySelectorAll("[data-fl-group]")], l = [...n.querySelectorAll("[data-fl-card]")], u = l.map((t) => ({
		search: e(t.dataset.search ?? ""),
		groups: c.map((e) => (t.getAttribute(`data-fl-g-${e.dataset.flGroup}`) ?? "").split(" ").filter((e) => e !== ""))
	})), d = () => {
		let n = function(e, n) {
			return e.map((e) => t(e, n));
		}(u, {
			query: e(s?.value ?? ""),
			groups: c.map(p)
		});
		l.forEach((e, t) => {
			e.hidden = !n[t];
		});
		let r = n.filter(Boolean).length;
		a !== null && (a.textContent = function(e, t, n) {
			return (t === n ? e.all : e.showing).replace(":shown", String(t)).replace(":total", String(n));
		}(i, r, l.length)), o !== null && (o.hidden = r > 0);
	}, f;
	s?.addEventListener("input", () => {
		clearTimeout(f), f = setTimeout(d, 500);
	}), r.addEventListener("change", (e) => {
		e.target !== s && d();
	}), r.addEventListener("submit", (e) => {
		e.preventDefault(), clearTimeout(f), d();
	}), r.addEventListener("reset", () => {
		clearTimeout(f), setTimeout(d, 0);
	}), n.querySelector("[data-fl-reset]")?.addEventListener("click", () => {
		r.reset(), s?.focus();
	}), r.hidden = !1;
}
function p(e) {
	let t = e.querySelector("select");
	return t === null ? [...e.querySelectorAll("input[type=\"checkbox\"]:checked")].map((e) => e.value) : t.value === "" ? [] : [t.value];
}
document.readyState === "loading" ? document.addEventListener("DOMContentLoaded", () => o()) : o();
export { i as SEARCH_DELAY, s as init, o as initAll };
