// assets/js/api.js
window.api = (function () {
  async function getJSON(url, params = {}) {
    const qs = new URLSearchParams(params).toString();
    const finalUrl = qs ? `${url}?${qs}` : url;
    const res = await fetch(finalUrl, { credentials: 'same-origin' });
    if (!res.ok) throw new Error(`HTTP ${res.status} em ${finalUrl}`);
    return res.json();
  }
  async function postJSON(url, body = {}) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(body)
    });
    if (!res.ok) throw new Error(`HTTP ${res.status} em ${url}`);
    return res.json();
  }
  return { getJSON, postJSON };
})();