const loader = document.getElementById('loader');
// Confirmation dialogs and loading indicator
document.addEventListener('submit', e => {
  const msg = e.target.dataset.confirm;
  if (msg && !confirm(msg)) { e.preventDefault(); return; }
  if (e.target.target !== '_blank' && !e.target.dataset.download) loader.classList.add('on');
});
window.addEventListener('pageshow', () => loader.classList.remove('on'));

// Charts
if (window.Chart) document.querySelectorAll('canvas[data-type]').forEach(c => new Chart(c, {
  type: c.dataset.type,
  data: { labels: JSON.parse(c.dataset.labels), datasets: [{ label: 'Total', data: JSON.parse(c.dataset.values),
    backgroundColor: ['#0b2545', '#1f6feb', '#7cb8ff', '#8a94a6', '#13315c', '#b9d6ff'] }] },
  options: { maintainAspectRatio: false, plugins: { legend: { display: c.dataset.type !== 'bar' } },
    scales: c.dataset.type === 'bar' ? { y: { beginAtZero: true, ticks: { precision: 0 } } } : {} }
}));

// Programme list follows the chosen department
const dep = document.getElementById('f_department_id'), prog = document.getElementById('f_program_id');
if (dep && prog && prog.dataset.map === undefined) {
  const map = JSON.parse(document.getElementById('programMap')?.textContent || 'null');
  if (map) {
    const sync = () => [...prog.options].forEach(o => { o.hidden = o.disabled = !!(o.value && dep.value && String(map[o.value]) !== dep.value); if (o.disabled && o.selected) prog.value = ''; });
    dep.addEventListener('change', sync); sync();
  }
}
