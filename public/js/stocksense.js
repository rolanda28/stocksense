/* Helper Chart.js untuk StockSense */
window.ssFormatNumber = function (v) {
  return new Intl.NumberFormat('id-ID').format(v);
};

window.ssLine = function (canvasId, labels, datasets, extraOptions) {
  var el = document.getElementById(canvasId);
  if (!el || !window.Chart) { return null; }
  var options = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: { legend: { position: 'bottom' } },
    scales: {
      x: { ticks: { maxTicksLimit: 8 }, grid: { display: false } },
      y: { ticks: { callback: function (v) { return window.ssFormatNumber(v); } } }
    }
  };
  if (extraOptions) { Object.assign(options, extraOptions); }
  return new Chart(el, { type: 'line', data: { labels: labels, datasets: datasets }, options: options });
};
