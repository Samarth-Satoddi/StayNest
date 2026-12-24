/**
 * StayNest — Lightweight Vanilla JS SVG / Canvas Charts (Zero external chart libraries)
 */
(function (global) {
  'use strict';

  function getThemeColors() {
    const dark = document.documentElement.getAttribute('data-theme') === 'dark';
    return {
      text: dark ? '#E2E8F0' : '#0F172A',
      muted: dark ? '#94A3B8' : '#64748B',
      grid: dark ? '#22304A' : '#E2E8F0',
      primary: '#065F46',
      secondary: '#10B981',
      accent: '#F59E0B',
      danger: '#DC2626',
      card: dark ? '#111A2C' : '#FFFFFF',
    };
  }

  /**
   * Renders a clean responsive bar chart on a <canvas>
   */
  global.snBarChart = function (canvasId, labels, values, unitPrefix) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const c = getThemeColors();
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.parentElement.getBoundingClientRect();
    const w = Math.max(260, rect.width);
    const h = 240;
    canvas.width = w * dpr;
    canvas.height = h * dpr;
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';
    ctx.scale(dpr, dpr);

    ctx.clearRect(0, 0, w, h);
    const pad = { top: 24, right: 16, bottom: 38, left: 56 };
    const cw = w - pad.left - pad.right;
    const ch = h - pad.top - pad.bottom;
    const maxVal = Math.max(1, ...values) * 1.18;

    // Grid lines
    ctx.strokeStyle = c.grid;
    ctx.lineWidth = 1;
    ctx.font = '600 11px Plus Jakarta Sans, sans-serif';
    ctx.fillStyle = c.muted;
    ctx.textAlign = 'right';

    const steps = 4;
    for (let i = 0; i <= steps; i++) {
      const y = pad.top + (ch / steps) * i;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(w - pad.right, y);
      ctx.stroke();

      const val = Math.round(maxVal - (maxVal / steps) * i);
      const label = unitPrefix === '₹'
        ? (val >= 1000 ? '₹' + Math.round(val / 1000) + 'k' : '₹' + val)
        : String(val);
      ctx.fillText(label, pad.left - 8, y + 4);
    }

    if (!labels.length) {
      ctx.fillStyle = c.muted;
      ctx.textAlign = 'center';
      ctx.fillText('No revenue records yet', w / 2, h / 2);
      return;
    }

    const slot = cw / labels.length;
    const barW = Math.min(44, slot * 0.56);

    labels.forEach((lbl, i) => {
      const v = Number(values[i] || 0);
      const bh = (v / maxVal) * ch;
      const x = pad.left + slot * i + (slot - barW) / 2;
      const y = pad.top + ch - bh;

      // Rounded bar
      const r = Math.min(8, barW / 2, bh);
      ctx.fillStyle = i === labels.length - 1 ? c.primary : c.secondary;
      ctx.beginPath();
      ctx.moveTo(x, y + bh);
      ctx.lineTo(x, y + r);
      ctx.quadraticCurveTo(x, y, x + r, y);
      ctx.lineTo(x + barW - r, y);
      ctx.quadraticCurveTo(x + barW, y, x + barW, y + r);
      ctx.lineTo(x + barW, y + bh);
      ctx.closePath();
      ctx.fill();

      ctx.fillStyle = c.muted;
      ctx.textAlign = 'center';
      ctx.fillText(lbl, x + barW / 2, h - 14);
    });
  };

  /**
   * Renders a clean SVG donut chart inside a container element
   */
  global.snDonutChart = function (containerId, segments, centerTitle, centerSub) {
    const el = document.getElementById(containerId);
    if (!el) return;
    const total = segments.reduce((s, x) => s + Number(x.value || 0), 0);
    const size = 152;
    const stroke = 20;
    const r = (size - stroke) / 2;
    const circ = 2 * Math.PI * r;
    let offset = 0;

    let arcs = '';
    if (total === 0) {
      arcs = `<circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" stroke="var(--sn-border)" stroke-width="${stroke}"/>`;
    } else {
      segments.forEach(seg => {
        const val = Number(seg.value || 0);
        if (val <= 0) return;
        const len = (val / total) * circ;
        arcs += `<circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" stroke="${seg.color}" stroke-width="${stroke}" stroke-dasharray="${len} ${circ - len}" stroke-dashoffset="${-offset}" transform="rotate(-90 ${size / 2} ${size / 2})" style="transition:stroke-dasharray 300ms ease;"/>`;
        offset += len;
      });
    }

    const legend = segments.map(seg => `
      <div class="d-flex align-items-center justify-content-between gap-2 small py-1">
        <span class="d-flex align-items-center gap-2 text-nowrap">
          <span style="width:10px;height:10px;border-radius:3px;background:${seg.color};display:inline-block;flex-shrink:0;"></span>
          <span>${seg.label}</span>
        </span>
        <strong class="text-nowrap">${seg.value}</strong>
      </div>
    `).join('');

    el.innerHTML = `
      <div class="d-flex flex-column align-items-center gap-3 w-100">
        <div class="position-relative" style="width:${size}px;height:${size}px;flex-shrink:0;">
          <svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}">${arcs}</svg>
          <div class="position-absolute top-50 start-50 translate-middle text-center">
            <div class="fw-bold fs-4 lh-1">${centerTitle}</div>
            <div class="text-muted small mt-1">${centerSub}</div>
          </div>
        </div>
        <div class="w-100 px-1">${legend}</div>
      </div>
    `;
  };
})(window);
