// Live search: browser -> fetch() -> api/search.php (JSON) -> DOM update, no page reload.
const BASE  = document.body.dataset.base || '';
const form  = document.getElementById('filters');
const grid  = document.getElementById('grid');
const pager = document.getElementById('pager');
const count = document.getElementById('count');
let timer, controller;

function card(p) {                                   // textContent only, so no XSS
  const a = document.createElement('a');
  a.className = 'card';
  a.href = BASE + '/product.php?id=' + encodeURIComponent(p.product_id);
  const img = document.createElement('img');
  img.src = BASE + '/assets/img/products/' + encodeURIComponent(p.image_path);
  img.alt = p.product_name; img.loading = 'lazy';
  img.onerror = () => { img.onerror = null; img.src = BASE + '/assets/img/placeholder.svg'; };
  const h  = document.createElement('h3'); h.textContent = p.product_name;
  const c  = document.createElement('p');  c.className = 'muted'; c.textContent = p.category_name;
  const pr = document.createElement('p');  pr.className = 'price'; pr.textContent = 'RM ' + Number(p.price).toFixed(2);
  a.append(img, h, c, pr);
  return a;
}
function btn(label, target, disabled) {
  const b = document.createElement('button');
  b.type = 'button'; b.textContent = label; b.disabled = disabled;
  b.addEventListener('click', () => load(target));
  return b;
}
async function load(page = 1) {
  const params = new URLSearchParams(new FormData(form));
  params.set('page', page);
  controller?.abort();                               // cancel the previous request
  controller = new AbortController();
  try {
    const res = await fetch(BASE + '/api/search.php?' + params, { signal: controller.signal, headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    if (data.rows.length) grid.replaceChildren(...data.rows.map(card));
    else grid.textContent = 'No products match your search.';
    count.textContent = data.total + ' product(s) found';
    history.replaceState(null, '', '?' + params);   // refresh and shared links keep the filters
    pager.replaceChildren();
    if (data.pages > 1) {
      pager.append(btn('Prev', data.page - 1, data.page <= 1),
        document.createTextNode(' Page ' + data.page + ' of ' + data.pages + ' '),
        btn('Next', data.page + 1, data.page >= data.pages));
    }
  } catch (err) {
    if (err.name !== 'AbortError') count.textContent = 'Search failed. Please try again.';
  }
}
form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => load(1), 300); });
form.addEventListener('submit', e => { e.preventDefault(); load(1); });
