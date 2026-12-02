// Run: node tests/scaling.test.js
// Pulls the calculator render() out of templates/card.php and runs it against a fake DOM,
// so the test breaks if the real code changes rather than checking a copy of it.
const fs = require('fs');
const src = fs.readFileSync(__dirname + '/../templates/card.php', 'utf8');
const start = src.indexOf('function tidy(n)');
const end = src.indexOf('if (input) { input.addEventListener');
if (start < 0 || end < 0) { console.error('Could not find calculator code in card.php'); process.exit(2); }
const body = src.slice(start, end);

function run(config, value) {
  const out = [];
  const list = { textContent: '', set innerHTML(v) { out.length = 0; }, appendChild(li) { out.push(li.textContent); } };
  const input = { value: String(value) };
  const i18n = { rangeError: 'RANGE' };
  const document = { createElement() { return { textContent: '' }; } };
  new Function('config', 'input', 'list', 'i18n', 'document', body + '; render();')(config, input, list, i18n, document);
  return list.textContent === 'RANGE' ? 'RANGE' : out;
}

let fails = 0;
function eq(label, a, b) { const ok = JSON.stringify(a) === JSON.stringify(b); if (!ok) { fails++; console.log('FAIL ' + label + '\n  got ' + JSON.stringify(a) + '\n  exp ' + JSON.stringify(b)); } }

const cfg = { batchSize: 4, rows: [
  { label: 'Flour', amount: 200, unit: 'g', unitLabel: 'g', scales: true },
  { label: 'Hardener', amount: 50, unit: 'parts', unitLabel: 'parts', scales: false },
  { label: 'Zero', amount: 0, unit: 'g' },
  { label: 'Oil', amount: 1.333, unit: 'ml', unitLabel: 'ml', role: 'Wet' },
] };
eq('doubling', run(cfg, 8), ['Flour: 400 g', 'Hardener: 50 parts', 'Wet: Oil: 2.67 ml']);
eq('same size', run(cfg, 4), ['Flour: 200 g', 'Hardener: 50 parts', 'Wet: Oil: 1.33 ml']);
eq('zero rejected', run(cfg, 0), 'RANGE');
eq('fraction accepted', run(cfg, 2), ['Flour: 100 g', 'Hardener: 50 parts', 'Wet: Oil: 0.67 ml']);
eq('half a batch of decimals', run(cfg, 2.5), ['Flour: 125 g', 'Hardener: 50 parts', 'Wet: Oil: 0.83 ml']);
eq('decimal comma accepted', run(cfg, '2,5'), ['Flour: 125 g', 'Hardener: 50 parts', 'Wet: Oil: 0.83 ml']);
eq('below minimum rejected', run(cfg, 0.001), 'RANGE');
eq('junk rejected', run(cfg, 'abc'), 'RANGE');
eq('too big rejected', run(cfg, 100001), 'RANGE');
eq('empty rejected', run(cfg, ''), 'RANGE');
eq('missing batchSize defaults to 1', run({ rows: [{ label: 'X', amount: 3, unitLabel: 'g' }] }, 2), ['X: 6 g']);
console.log(fails ? fails + ' failed' : 'scaling ok');
process.exit(fails ? 1 : 0);
