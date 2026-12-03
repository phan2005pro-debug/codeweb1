(function () {
  const pad = n => String(n).padStart(2, '0'), desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
  const rng = (a, b) => { const r = []; if (a <= b) for (let i = a; i <= b; i++) r.push(i); else for (let i = a; i >= b; i--) r.push(i); return r };
  const sel = (list, title, blank) => {
    const s = document.createElement('select'); s.title = title;
    if (blank) s.add(new Option('--', ''));
    list.forEach(v => s.add(new Option(pad(v), pad(v)))); return s;
  };
  const sep = t => { const i = document.createElement('i'); i.textContent = t; return i };

  function enhance(inp) {
    const full = inp.type === 'datetime-local', blank = !inp.required, y0 = new Date().getFullYear(), birth = /sinh/.test(inp.name);
    const d = sel(rng(1, 31), 'Ngày', blank), m = sel(rng(1, 12), 'Tháng', blank);
    const y = sel(birth ? rng(y0, y0 - 110) : rng(y0 - 5, y0 + 3), 'Năm', blank), h = sel(rng(0, 23), 'Giờ'), mi = sel(rng(0, 59), 'Phút');
    const box = document.createElement('span'); box.className = 'dtp';
    box.append(d, sep('/'), m, sep('/'), y);
    if (full) box.append(sep('lúc'), h, sep(':'), mi);
    inp.style.display = 'none'; inp.after(box);

    const set = v => desc.set.call(inp, v);
    const sync = () => {
      const p = (desc.get.call(inp) || '').match(/^(\d{4})-(\d\d)-(\d\d)(?:[T ](\d\d):(\d\d))?/);
      if (!p) { if (blank) d.value = m.value = y.value = ''; return }
      d.value = p[3]; m.value = p[2]; y.value = p[1];
      if (y.value !== p[1]) { y.add(new Option(p[1], p[1])); y.value = p[1] }
      if (full) { h.value = p[4] || '00'; mi.value = p[5] || '00' }
    };
    const push = () => {
      if (!d.value || !m.value || !y.value) set('');
      else {
        const last = new Date(+y.value, +m.value, 0).getDate(); if (+d.value > last) d.value = pad(last);
        set(`${y.value}-${m.value}-${d.value}` + (full ? `T${h.value}:${mi.value}` : ''));
      }
      inp.dispatchEvent(new Event('change', { bubbles: true }));
    };
    [d, m, y, h, mi].forEach(s => s.addEventListener('change', push));
    Object.defineProperty(inp, 'value', { get() { return desc.get.call(inp) }, set(v) { desc.set.call(inp, v); sync() }, configurable: true });
    if (inp.form) inp.form.addEventListener('reset', () => setTimeout(sync));
    sync();
  }
  document.querySelectorAll('input[type=date],input[type=datetime-local]').forEach(enhance);
})();
