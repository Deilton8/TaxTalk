/* TAX TALK — Bilhetes: gerador de códigos QR (modo bytes, correcção de erros M, versões 1–10).
   Sem dependências. Uso:  TTQR.svg(texto, {borda: 4})  → elemento <svg>;  TTQR.matrix(texto) → matriz booleana. */
(function (root) {
  'use strict';
  // Tabelas (nível M) por versão 1..10
  var ECC_PER_BLOCK = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
  var NUM_BLOCKS    = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];
  var MAX_VER = 10, FORMAT_M = 0; // bits do nível M

  function rawModules(v) {
    var r = (16 * v + 128) * v + 64;
    if (v >= 2) { var n = Math.floor(v / 7) + 2; r -= (25 * n - 10) * n - 55; if (v >= 7) r -= 36; }
    return r;
  }
  function dataCodewords(v) { return Math.floor(rawModules(v) / 8) - ECC_PER_BLOCK[v] * NUM_BLOCKS[v]; }
  function alignPositions(v) {
    if (v === 1) return [];
    var n = Math.floor(v / 7) + 2, size = v * 4 + 17;
    var step = Math.ceil((v * 4 + 4) / (n * 2 - 2)) * 2, res = [6];
    for (var pos = size - 7; res.length < n; pos -= step) res.splice(1, 0, pos);
    return res;
  }
  function utf8(str) {
    var out = [], s = unescape(encodeURIComponent(str));
    for (var i = 0; i < s.length; i++) out.push(s.charCodeAt(i));
    return out;
  }
  // GF(256)
  function mul(x, y) { var z = 0; for (var i = 7; i >= 0; i--) { z = (z << 1) ^ ((z >>> 7) * 0x11D); z ^= ((y >>> i) & 1) * x; } return z; }
  function rsDivisor(deg) {
    var r = []; for (var i = 0; i < deg - 1; i++) r.push(0); r.push(1);
    var root = 1;
    for (var i2 = 0; i2 < deg; i2++) {
      for (var j = 0; j < r.length; j++) { r[j] = mul(r[j], root); if (j + 1 < r.length) r[j] ^= r[j + 1]; }
      root = mul(root, 0x02);
    }
    return r;
  }
  function rsRemainder(data, div) {
    var r = div.map(function () { return 0; });
    data.forEach(function (b) {
      var f = b ^ r.shift(); r.push(0);
      div.forEach(function (c, i) { r[i] ^= mul(c, f); });
    });
    return r;
  }
  function addBits(buf, val, len) { for (var i = len - 1; i >= 0; i--) buf.push((val >>> i) & 1); }

  function encode(text) {
    var bytes = utf8(text), ver, bits;
    for (ver = 1; ver <= MAX_VER; ver++) {
      var ccBits = ver < 10 ? 8 : 16;
      if (bytes.length >= (1 << ccBits)) continue;
      if (4 + ccBits + bytes.length * 8 <= dataCodewords(ver) * 8) { bits = []; addBits(bits, 4, 4); addBits(bits, bytes.length, ccBits); break; }
    }
    if (ver > MAX_VER) throw new Error('Texto demasiado longo para o QR');
    bytes.forEach(function (b) { addBits(bits, b, 8); });
    var cap = dataCodewords(ver) * 8;
    addBits(bits, 0, Math.min(4, cap - bits.length));
    addBits(bits, 0, (8 - bits.length % 8) % 8);
    for (var pad = 0xEC; bits.length < cap; pad ^= 0xEC ^ 0x11) addBits(bits, pad, 8);
    var data = [];
    for (var i = 0; i < bits.length; i += 8) { var b = 0; for (var k = 0; k < 8; k++) b = (b << 1) | bits[i + k]; data.push(b); }
    return { ver: ver, data: data };
  }

  function addEccInterleave(data, ver) {
    var nb = NUM_BLOCKS[ver], eccLen = ECC_PER_BLOCK[ver], raw = Math.floor(rawModules(ver) / 8);
    var shortBlocks = nb - raw % nb, shortLen = Math.floor(raw / nb), blocks = [], div = rsDivisor(eccLen), k = 0;
    for (var i = 0; i < nb; i++) {
      var dat = data.slice(k, k + shortLen - eccLen + (i < shortBlocks ? 0 : 1)); k += dat.length;
      var ecc = rsRemainder(dat, div);
      if (i < shortBlocks) dat.push(0);
      blocks.push(dat.concat(ecc));
    }
    var out = [];
    for (var x = 0; x < blocks[0].length; x++) blocks.forEach(function (blk, j) { if (x !== shortLen - eccLen || j >= shortBlocks) out.push(blk[x]); });
    return out;
  }

  function build(text) {
    var e = encode(text), ver = e.ver, size = ver * 4 + 17;
    var mod = [], fn = [];
    for (var y = 0; y < size; y++) { mod.push(new Array(size).fill(false)); fn.push(new Array(size).fill(false)); }
    function setFn(x, y, d) { mod[y][x] = d; fn[y][x] = true; }
    function bit(v, i) { return ((v >>> i) & 1) !== 0; }
    // padrões de função
    for (var i = 0; i < size; i++) { setFn(6, i, i % 2 === 0); setFn(i, 6, i % 2 === 0); }
    function finder(cx, cy) {
      for (var dy = -4; dy <= 4; dy++) for (var dx = -4; dx <= 4; dx++) {
        var d = Math.max(Math.abs(dx), Math.abs(dy)), xx = cx + dx, yy = cy + dy;
        if (xx >= 0 && xx < size && yy >= 0 && yy < size) setFn(xx, yy, d !== 2 && d !== 4);
      }
    }
    finder(3, 3); finder(size - 4, 3); finder(3, size - 4);
    var ap = alignPositions(ver), n = ap.length;
    for (var a = 0; a < n; a++) for (var b = 0; b < n; b++) {
      if ((a === 0 && b === 0) || (a === 0 && b === n - 1) || (a === n - 1 && b === 0)) continue;
      for (var dy2 = -2; dy2 <= 2; dy2++) for (var dx2 = -2; dx2 <= 2; dx2++) setFn(ap[a] + dx2, ap[b] + dy2, Math.max(Math.abs(dx2), Math.abs(dy2)) !== 1);
    }
    function drawFormat(mask) {
      var d = (FORMAT_M << 3) | mask, rem = d;
      for (var i3 = 0; i3 < 10; i3++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
      var bits = ((d << 10) | rem) ^ 0x5412;
      for (var i4 = 0; i4 <= 5; i4++) setFn(8, i4, bit(bits, i4));
      setFn(8, 7, bit(bits, 6)); setFn(8, 8, bit(bits, 7)); setFn(7, 8, bit(bits, 8));
      for (var i5 = 9; i5 < 15; i5++) setFn(14 - i5, 8, bit(bits, i5));
      for (var i6 = 0; i6 < 8; i6++) setFn(size - 1 - i6, 8, bit(bits, i6));
      for (var i7 = 8; i7 < 15; i7++) setFn(8, size - 15 + i7, bit(bits, i7));
      setFn(8, size - 8, true);
    }
    drawFormat(0);
    if (ver >= 7) {
      var rem2 = ver;
      for (var i8 = 0; i8 < 12; i8++) rem2 = (rem2 << 1) ^ ((rem2 >>> 11) * 0x1F25);
      var vb = (ver << 12) | rem2;
      for (var i9 = 0; i9 < 18; i9++) { var bt = bit(vb, i9), aa = size - 11 + i9 % 3, bb = Math.floor(i9 / 3); setFn(aa, bb, bt); setFn(bb, aa, bt); }
    }
    // dados em ziguezague
    var cw = addEccInterleave(e.data, ver), idx = 0;
    for (var right = size - 1; right >= 1; right -= 2) {
      if (right === 6) right = 5;
      for (var vert = 0; vert < size; vert++) for (var j = 0; j < 2; j++) {
        var x = right - j, up = ((right + 1) & 2) === 0, y = up ? size - 1 - vert : vert;
        if (!fn[y][x] && idx < cw.length * 8) { mod[y][x] = bit(cw[idx >>> 3], 7 - (idx & 7)); idx++; }
      }
    }
    function applyMask(m) {
      for (var y = 0; y < size; y++) for (var x = 0; x < size; x++) {
        var inv;
        switch (m) {
          case 0: inv = (x + y) % 2 === 0; break;
          case 1: inv = y % 2 === 0; break;
          case 2: inv = x % 3 === 0; break;
          case 3: inv = (x + y) % 3 === 0; break;
          case 4: inv = (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0; break;
          case 5: inv = x * y % 2 + x * y % 3 === 0; break;
          case 6: inv = (x * y % 2 + x * y % 3) % 2 === 0; break;
          default: inv = ((x + y) % 2 + x * y % 3) % 2 === 0;
        }
        if (!fn[y][x] && inv) mod[y][x] = !mod[y][x];
      }
    }
    function penalty() {
      var r = 0, dark = 0, x, y, run, i;
      for (y = 0; y < size; y++) { run = 1; for (x = 1; x < size; x++) { if (mod[y][x] === mod[y][x - 1]) { run++; if (run === 5) r += 3; else if (run > 5) r++; } else run = 1; } }
      for (x = 0; x < size; x++) { run = 1; for (y = 1; y < size; y++) { if (mod[y][x] === mod[y - 1][x]) { run++; if (run === 5) r += 3; else if (run > 5) r++; } else run = 1; } }
      for (y = 0; y < size - 1; y++) for (x = 0; x < size - 1; x++) { var c = mod[y][x]; if (c === mod[y][x + 1] && c === mod[y + 1][x] && c === mod[y + 1][x + 1]) r += 3; }
      var pat = [true, false, true, true, true, false, true, false, false, false, false];
      function match(get) { for (var k = 0; k < 11; k++) if (get(k) !== pat[k]) return false; return true; }
      function matchRev(get) { for (var k = 0; k < 11; k++) if (get(10 - k) !== pat[k]) return false; return true; }
      for (y = 0; y < size; y++) for (x = 0; x <= size - 11; x++) {
        if (match(function (k) { return mod[y][x + k]; }) || matchRev(function (k) { return mod[y][x + k]; })) r += 40;
        if (match(function (k) { return mod[x + k][y]; }) || matchRev(function (k) { return mod[x + k][y]; })) r += 40;
      }
      for (y = 0; y < size; y++) for (x = 0; x < size; x++) if (mod[y][x]) dark++;
      var total = size * size, k2 = Math.ceil(Math.abs(dark * 20 - total * 10) / total) - 1;
      return r + Math.max(0, k2) * 10;
    }
    var best = 0, bestPen = Infinity;
    for (i = 0; i < 8; i++) { applyMask(i); drawFormat(i); var p = penalty(); if (p < bestPen) { bestPen = p; best = i; } applyMask(i); }
    applyMask(best); drawFormat(best);
    return mod;
  }

  function svg(text, opts) {
    var border = (opts && opts.borda != null) ? opts.borda : 4, m = build(String(text)), n = m.length, d = [];
    for (var y = 0; y < n; y++) for (var x = 0; x < n; x++) if (m[y][x]) d.push('M' + (x + border) + ',' + (y + border) + 'h1v1h-1z');
    var NS = 'http://www.w3.org/2000/svg', s = document.createElementNS(NS, 'svg');
    s.setAttribute('viewBox', '0 0 ' + (n + border * 2) + ' ' + (n + border * 2));
    s.setAttribute('role', 'img'); s.setAttribute('aria-label', 'Código QR do bilhete');
    s.setAttribute('shape-rendering', 'crispEdges');
    var bg = document.createElementNS(NS, 'rect'); bg.setAttribute('width', '100%'); bg.setAttribute('height', '100%'); bg.setAttribute('fill', '#ffffff'); s.appendChild(bg);
    var p = document.createElementNS(NS, 'path'); p.setAttribute('d', d.join('')); p.setAttribute('fill', '#0b1b2b'); s.appendChild(p);
    return s;
  }
  root.TTQR = { matrix: build, svg: svg };
  if (typeof module !== 'undefined') module.exports = root.TTQR;
})(typeof window !== 'undefined' ? window : globalThis);
