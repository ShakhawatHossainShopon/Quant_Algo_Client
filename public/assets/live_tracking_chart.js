(function () {
  'use strict';

  const ltState = {
    chart: null,
    candleSeries: null,
    lineSeriesMap: {},
    zonesPrim: null,
    posPrim: null,
    pdhLine: null,
    pdlLine: null,
    lastSymbol: null,
    lastTf: null,
    lastCount: 0,
    ro: null,
  };

  class ZoneBoxesPrimitive {
    constructor() {
      this._chart = null;
      this._series = null;
      this._requestUpdate = null;
      this._zones = [];
    }
    attached({ chart, series, requestUpdate }) {
      this._chart = chart;
      this._series = series;
      this._requestUpdate = requestUpdate;
    }
    detached() {
      this._chart = null;
      this._series = null;
      this._requestUpdate = null;
    }
    setZones(list) {
      this._zones = list || [];
      if (this._requestUpdate) this._requestUpdate();
    }
    requestUpdate() {
      if (this._requestUpdate) this._requestUpdate();
    }
    updateAllViews() {}
    paneViews() {
      const self = this;
      const computeDrawZones = (w) => {
        const ts = self._chart.timeScale();
        const series = self._series;
        const list = [];
        self._zones.forEach((z) => {
          const x1Raw = ts.logicalToCoordinate(z.idx1);
          const x2Raw = ts.logicalToCoordinate(z.idx2);
          const yHi = series.priceToCoordinate(z.high);
          const yLo = series.priceToCoordinate(z.low);
          if (x1Raw === null || x2Raw === null || yHi === null || yLo === null) return;
          const isSwing = z.kind === 'swing_hi' || z.kind === 'swing_lo';
          if (isSwing) {
            if (x1Raw < -20 || x1Raw > w + 20) return;
            list.push({ z, x1: x1Raw, x2: x1Raw, yHi, yLo, isSwing: true });
            return;
          }
          const x1 = Math.max(-4, x1Raw);
          const x2 = Math.min(w + 4, Math.max(x1 + 14, x2Raw));
          if (x2 < 0 || x1 > w) return;
          list.push({ z, x1, x2, yHi, yLo, isSwing: false });
        });
        return list;
      };

      const drawCleanLabel = (ctx, text, cx, cy, fg) => {
        ctx.font = 'bold 10px JetBrains Mono, monospace';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.lineJoin = 'round';
        ctx.lineWidth = 4;
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.96)';
        ctx.strokeText(text, Math.round(cx), Math.round(cy));
        ctx.fillStyle = fg;
        ctx.fillText(text, Math.round(cx), Math.round(cy));
      };

      return [
        {
          zOrder() { return 'bottom'; },
          renderer() {
            return {
              draw(target) {
                if (!self._chart || !self._series || !self._zones.length) return;
                target.useMediaCoordinateSpace((scope) => {
                  const ctx = scope.context;
                  const w = scope.mediaSize.width;
                  const items = computeDrawZones(w);
                  items.forEach(({ z, x1, x2, yHi, yLo, isSwing }) => {
                    if (isSwing) return;
                    const isMss = z.kind === 'mss_bull' || z.kind === 'mss_bear';
                    const isLiq = z.kind === 'liq_bsl' || z.kind === 'liq_ssl';
                    const isStruct = z.kind === 'struct_hh' || z.kind === 'struct_ll';
                    const isFvg = z.kind === 'bull_fvg' || z.kind === 'bear_fvg';
                    const isBb = z.kind === 'bull_bb' || z.kind === 'bear_bb';
                    const isBull = z.kind === 'bull_ob' || z.kind === 'bull_fvg' || z.kind === 'bull_bb' || z.kind === 'mss_bull' || z.kind === 'liq_bsl' || z.kind === 'struct_ll';
                    const isIdm = String(z.label || '').includes('IDM');
                    const isSweep = String(z.label || '').includes('Sweep');
                    const isTemp = Boolean(z.is_temp || String(z.label || '').startsWith('t-'));

                    ctx.save();
                    if (isMss || isLiq || isStruct) {
                      const y = (yHi + yLo) * 0.5;
                      if (isIdm || isSweep) {
                        ctx.strokeStyle = isSweep ? 'rgba(217, 119, 6, 0.90)' : (z.mitigated ? 'rgba(217, 119, 6, 0.52)' : 'rgba(217, 119, 6, 0.92)');
                        ctx.lineWidth = isSweep ? 1.5 : (z.mitigated ? 1.2 : 1.6);
                        ctx.setLineDash([4, 3]);
                      } else if (isStruct) {
                        const isHiStruct = z.kind === 'struct_hh';
                        ctx.strokeStyle = isTemp
                          ? (isHiStruct ? 'rgba(225, 29, 72, 0.55)' : 'rgba(5, 150, 105, 0.55)')
                          : (isHiStruct ? 'rgba(225, 29, 72, 0.78)' : 'rgba(5, 150, 105, 0.78)');
                        ctx.lineWidth = isTemp ? 1.1 : 1.3;
                        ctx.setLineDash(isTemp ? [4, 3] : []);
                      } else {
                        ctx.strokeStyle = isMss
                          ? (isBull ? 'rgba(5, 150, 105, 0.95)' : 'rgba(225, 29, 72, 0.95)')
                          : (z.mitigated
                              ? (isBull ? 'rgba(5, 150, 105, 0.30)' : 'rgba(225, 29, 72, 0.30)')
                              : (isBull ? 'rgba(5, 150, 105, 0.68)' : 'rgba(225, 29, 72, 0.68)'));
                        ctx.lineWidth = isMss ? 1.6 : 1.1;
                        ctx.setLineDash(isMss ? [] : [2, 3]);
                      }
                      ctx.beginPath();
                      ctx.moveTo(x1, y);
                      ctx.lineTo(x2, y);
                      ctx.stroke();
                      ctx.setLineDash([]);
                      ctx.restore();
                      return;
                    }

                    const top = Math.min(yHi, yLo);
                    const boxH = Math.max(4, Math.abs(yLo - yHi));
                    const boxW = Math.max(6, x2 - x1);
                    if (isFvg) {
                      ctx.fillStyle = z.mitigated
                        ? (isBull ? 'rgba(14, 165, 233, 0.05)' : 'rgba(249, 115, 22, 0.05)')
                        : (isBull ? 'rgba(14, 165, 233, 0.17)' : 'rgba(249, 115, 22, 0.17)');
                      ctx.strokeStyle = z.mitigated
                        ? (isBull ? 'rgba(14, 165, 233, 0.25)' : 'rgba(249, 115, 22, 0.25)')
                        : (isBull ? 'rgba(2, 132, 199, 0.72)' : 'rgba(234, 88, 12, 0.72)');
                    } else if (isBb) {
                      ctx.fillStyle = z.mitigated
                        ? 'rgba(124, 58, 237, 0.04)'
                        : (isBull ? 'rgba(139, 92, 246, 0.17)' : 'rgba(168, 85, 247, 0.17)');
                      ctx.strokeStyle = z.mitigated
                        ? 'rgba(124, 58, 237, 0.25)'
                        : (isBull ? 'rgba(109, 40, 217, 0.75)' : 'rgba(147, 51, 234, 0.75)');
                    } else {
                      ctx.fillStyle = z.mitigated
                        ? (isBull ? 'rgba(16, 185, 129, 0.06)' : 'rgba(244, 63, 94, 0.06)')
                        : (isBull ? 'rgba(16, 185, 129, 0.18)' : 'rgba(244, 63, 94, 0.18)');
                      ctx.strokeStyle = z.mitigated
                        ? (isBull ? 'rgba(16, 185, 129, 0.28)' : 'rgba(244, 63, 94, 0.28)')
                        : (isBull ? 'rgba(5, 150, 105, 0.75)' : 'rgba(225, 29, 72, 0.75)');
                    }
                    ctx.fillRect(x1, top, boxW, boxH);
                    ctx.lineWidth = 1;
                    ctx.setLineDash(z.mitigated ? [2, 2] : (isBb ? [5, 2] : []));
                    ctx.strokeRect(x1, top, boxW, boxH);
                    ctx.setLineDash([]);
                    if (z.label && boxW >= 20 && !z.mitigated) {
                      ctx.font = 'bold 10px JetBrains Mono, monospace';
                      ctx.fillStyle = isFvg
                        ? (isBull ? 'rgba(3, 105, 161, 0.95)' : 'rgba(194, 65, 12, 0.95)')
                        : (isBb ? 'rgba(109, 40, 217, 0.95)' : (isBull ? 'rgba(4, 120, 87, 0.95)' : 'rgba(190, 18, 60, 0.95)'));
                      ctx.fillText(z.label, x1 + 3, top + 11);
                    }
                    ctx.restore();
                  });
                });
              },
            };
          },
        },
        {
          zOrder() { return 'top'; },
          renderer() {
            return {
              draw(target) {
                if (!self._chart || !self._series || !self._zones.length) return;
                target.useMediaCoordinateSpace((scope) => {
                  const ctx = scope.context;
                  const w = scope.mediaSize.width;
                  const items = computeDrawZones(w);
                  items.forEach(({ z, x1, x2, yHi, yLo, isSwing }) => {
                    if (isSwing && z.label) {
                      const isHi = z.kind === 'swing_hi';
                      const fg = (z.label.endsWith('HH') || z.label.endsWith('HL')) ? '#047857' : '#be123c';
                      const yPt = isHi ? yHi : yLo;
                      ctx.save();
                      ctx.beginPath();
                      ctx.arc(x1, yPt, 2.5, 0, Math.PI * 2);
                      ctx.fillStyle = fg;
                      ctx.fill();
                      drawCleanLabel(ctx, z.label, x1, isHi ? (yPt - 10) : (yPt + 11), fg);
                      ctx.restore();
                      return;
                    }
                    const isMss = z.kind === 'mss_bull' || z.kind === 'mss_bear';
                    const isLiq = z.kind === 'liq_bsl' || z.kind === 'liq_ssl';
                    const isStruct = z.kind === 'struct_hh' || z.kind === 'struct_ll';
                    if ((!isMss && !isLiq && !isStruct) || !z.label) return;
                    const isIdm = String(z.label || '').includes('IDM');
                    const isSweep = String(z.label || '').includes('Sweep');
                    const isTemp = Boolean(z.is_temp || String(z.label || '').startsWith('t-'));
                    if (z.mitigated && !isMss && !isIdm && !isSweep && !isStruct) return;
                    const visLeft = Math.max(0, x1);
                    const visRight = Math.min(w, x2);
                    if (visRight - visLeft < 6) return;
                    const isBull = z.kind === 'mss_bull' || z.kind === 'liq_bsl' || z.kind === 'struct_ll';
                    const y = (yHi + yLo) * 0.5;
                    const cx = Math.max(32, Math.min(w - 32, (visLeft + visRight) * 0.5));
                    ctx.save();
                    if (isIdm || isSweep) {
                      drawCleanLabel(ctx, z.label, cx, y, '#b45309');
                    } else if (isStruct) {
                      const fg = z.kind === 'struct_hh' ? (isTemp ? 'rgba(225, 29, 72, 0.78)' : '#be123c') : (isTemp ? 'rgba(5, 150, 105, 0.78)' : '#047857');
                      drawCleanLabel(ctx, z.label, cx, y, fg);
                    } else {
                      drawCleanLabel(ctx, z.label, cx, y, isBull ? '#047857' : '#be123c');
                    }
                    ctx.restore();
                  });
                });
              },
            };
          },
        },
      ];
    }
  }

  class ForecastPositionsPrimitive {
    constructor() {
      this._chart = null;
      this._series = null;
      this._requestUpdate = null;
      this._positions = [];
    }
    attached({ chart, series, requestUpdate }) {
      this._chart = chart;
      this._series = series;
      this._requestUpdate = requestUpdate;
    }
    detached() {
      this._chart = null;
      this._series = null;
      this._requestUpdate = null;
    }
    setPositions(list) {
      this._positions = list || [];
      if (this._requestUpdate) this._requestUpdate();
    }
    requestUpdate() {
      if (this._requestUpdate) this._requestUpdate();
    }
    updateAllViews() {}
    paneViews() {
      const self = this;
      return [{
        zOrder() { return 'bottom'; },
        renderer() {
          return {
            draw(target) {
              if (!self._chart || !self._series || !self._positions.length) return;
              target.useMediaCoordinateSpace((scope) => {
                const ctx = scope.context;
                const w = scope.mediaSize.width;
                const h = scope.mediaSize.height;
                const ts = self._chart.timeScale();
                const series = self._series;
                self._positions.forEach((prim) => {
                  const x1 = ts.logicalToCoordinate(prim.idx1);
                  const x2Raw = ts.logicalToCoordinate(prim.idx2);
                  const yEntry = series.priceToCoordinate(prim.entry);
                  const ySl = series.priceToCoordinate(prim.sl);
                  const yTp = series.priceToCoordinate(prim.tp);
                  if (x1 === null || x2Raw === null || yEntry === null || ySl === null || yTp === null) return;
                  const spanW = Math.max(16, x2Raw - x1);
                  const xEnd = x1 + spanW;
                  if (xEnd < -10 || x1 > w + 10) return;

                  ctx.save();
                  ctx.fillStyle = 'rgba(8, 153, 129, 0.16)';
                  ctx.fillRect(x1, Math.min(yEntry, yTp), spanW, Math.max(2, Math.abs(yTp - yEntry)));
                  ctx.fillStyle = 'rgba(242, 54, 69, 0.16)';
                  ctx.fillRect(x1, Math.min(yEntry, ySl), spanW, Math.max(2, Math.abs(ySl - yEntry)));

                  [
                    [yTp, 'rgba(8, 153, 129, 0.85)'],
                    [ySl, 'rgba(242, 54, 69, 0.85)'],
                    [yEntry, 'rgba(79, 70, 229, 0.85)'],
                  ].forEach(([yy, col]) => {
                    ctx.strokeStyle = col;
                    ctx.lineWidth = 1.2;
                    ctx.beginPath();
                    ctx.moveTo(x1, yy);
                    ctx.lineTo(xEnd, yy);
                    ctx.stroke();
                  });

                  const dirLabel = prim.direction === 'BUY' ? 'LONG' : 'SHORT';
                  const tag = prim.isOpen
                    ? `${dirLabel} OPEN · ${prim.pnl >= 0 ? '+' : ''}$${Number(prim.pnl || 0).toFixed(2)}`
                    : `${dirLabel} ${prim.pnl >= 0 ? '+' : ''}$${Number(prim.pnl || 0).toFixed(2)}`;
                  ctx.font = 'bold 10px JetBrains Mono, monospace';
                  const tw = ctx.measureText(tag).width + 10;
                  const rawBadgeY = prim.direction === 'BUY' ? (yTp - 19) : (yTp + 4);
                  const badgeY = Math.max(4, Math.min(h - 21, rawBadgeY));
                  ctx.fillStyle = prim.isOpen ? 'rgba(79, 70, 229, 0.92)' : ((prim.pnl ?? 1) >= 0 ? 'rgba(8, 153, 129, 0.90)' : 'rgba(242, 54, 69, 0.90)');
                  ctx.beginPath();
                  ctx.roundRect(x1, badgeY, tw, 16, 3);
                  ctx.fill();
                  ctx.fillStyle = '#ffffff';
                  ctx.fillText(tag, x1 + 5, badgeY + 11.5);
                  ctx.restore();
                });
              });
            },
          };
        },
      }];
    }
  }

  function timeToLogicalIdx(candles, unixTime, tfSec) {
    if (!candles.length || unixTime == null) return 0;
    if (unixTime <= candles[0].time) {
      return -Math.min(45, Math.round((candles[0].time - unixTime) / Math.max(60, tfSec)));
    }
    let lo = 0;
    let hi = candles.length - 1;
    let ans = hi;
    while (lo <= hi) {
      const mid = (lo + hi) >> 1;
      if (candles[mid].time >= unixTime) {
        ans = mid;
        hi = mid - 1;
      } else {
        lo = mid + 1;
      }
    }
    return ans;
  }

  function ensureChart(container, digits) {
    if (ltState.chart || !container || !window.LightweightCharts) return;
    const minMove = Number((1 / Math.pow(10, Math.max(0, digits))).toFixed(digits));
    const chart = window.LightweightCharts.createChart(container, {
      width: Math.max(300, container.clientWidth || 700),
      height: container.clientHeight || 460,
      layout: {
        background: { type: 'solid', color: '#ffffff' },
        textColor: '#334155',
        fontFamily: 'Inter, -apple-system, BlinkMacSystemFont, sans-serif',
        fontSize: 11,
      },
      grid: {
        vertLines: { color: '#f1f5f9' },
        horzLines: { color: '#f1f5f9' },
      },
      crosshair: { mode: window.LightweightCharts.CrosshairMode.Normal },
      rightPriceScale: { borderColor: '#cbd5e1', scaleMargins: { top: 0.10, bottom: 0.10 } },
      timeScale: { borderColor: '#cbd5e1', timeVisible: true, secondsVisible: false, rightOffset: 10, barSpacing: 9 },
    });
    const cs = chart.addCandlestickSeries({
      upColor: '#10b981',
      downColor: '#f43f5e',
      borderVisible: false,
      wickUpColor: '#10b981',
      wickDownColor: '#f43f5e',
      priceFormat: { type: 'price', precision: digits, minMove },
    });
    const zonesPrim = new ZoneBoxesPrimitive();
    const posPrim = new ForecastPositionsPrimitive();
    cs.attachPrimitive(zonesPrim);
    cs.attachPrimitive(posPrim);

    ltState.chart = chart;
    ltState.candleSeries = cs;
    ltState.zonesPrim = zonesPrim;
    ltState.posPrim = posPrim;
    ltState.lineSeriesMap = {};

    if (typeof ResizeObserver !== 'undefined') {
      ltState.ro = new ResizeObserver(() => {
        if (!ltState.chart || !container) return;
        const w = container.clientWidth;
        if (w > 50) ltState.chart.applyOptions({ width: w, height: container.clientHeight || 460 });
      });
      ltState.ro.observe(container);
    }
  }

  function renderLiveTrackingChart(lt, openPositions, closedTrades, filters) {
    const container = document.getElementById('ac-tracking-chart');
    if (!container) return;
    if (!lt || !Array.isArray(lt.candles) || !lt.candles.length || !window.LightweightCharts) {
      return;
    }

    const digits = Number(lt.digits ?? 2);
    const tfSec = Number(lt.timeframe_seconds || 300);
    const symbolChanged = ltState.lastSymbol !== lt.symbol || ltState.lastTf !== lt.timeframe;
    ensureChart(container, digits);
    if (!ltState.chart || !ltState.candleSeries) return;

    const minMove = Number((1 / Math.pow(10, Math.max(0, digits))).toFixed(digits));
    ltState.candleSeries.applyOptions({ priceFormat: { type: 'price', precision: digits, minMove } });
    ltState.candleSeries.setData(lt.candles);

    // Line overlays (EMA 20 / EMA 50)
    const activeIds = new Set();
    (lt.series || []).forEach((s) => {
      activeIds.add(s.id);
      if (!ltState.lineSeriesMap[s.id]) {
        ltState.lineSeriesMap[s.id] = ltState.chart.addLineSeries({
          color: s.color || '#2563EB',
          lineWidth: s.lineWidth || 1,
          lineStyle: s.lineStyle || 0,
          priceLineVisible: false,
          lastValueVisible: false,
        });
      }
      ltState.lineSeriesMap[s.id].setData(s.data || []);
    });
    Object.keys(ltState.lineSeriesMap).forEach((k) => {
      if (!activeIds.has(k)) ltState.lineSeriesMap[k].setData([]);
    });

    // Optional D1 PDH / PDL horizontal price lines
    if (ltState.pdhLine) { ltState.candleSeries.removePriceLine(ltState.pdhLine); ltState.pdhLine = null; }
    if (ltState.pdlLine) { ltState.candleSeries.removePriceLine(ltState.pdlLine); ltState.pdlLine = null; }
    if (filters.showD1 && lt.d1_bias) {
      if (lt.d1_bias.pdh) {
        ltState.pdhLine = ltState.candleSeries.createPriceLine({
          price: Number(lt.d1_bias.pdh), color: 'rgba(225, 29, 72, 0.72)', lineWidth: 1, lineStyle: 2, axisLabelVisible: true, title: 'PDH',
        });
      }
      if (lt.d1_bias.pdl) {
        ltState.pdlLine = ltState.candleSeries.createPriceLine({
          price: Number(lt.d1_bias.pdl), color: 'rgba(5, 150, 105, 0.72)', lineWidth: 1, lineStyle: 2, axisLabelVisible: true, title: 'PDL',
        });
      }
    }

    // Build filtered primitives (Market Structure + Liquidity + Strategy)
    const candles = lt.candles;
    const lastIdx = candles.length - 1;
    const curTime = candles[lastIdx].time;
    const combinedRaw = [];
    (lt.analysis_primitives || []).forEach((p) => {
      const lbl = String(p.label || '');
      const isLq = lbl.includes('LQ');
      if (isLq && !filters.showLiq) return;
      if (!isLq && !filters.showMs) return;
      combinedRaw.push(p);
    });
    if (filters.showStrat) {
      (lt.strategy_primitives || []).forEach((p) => combinedRaw.push(p));
    }

    const zones = [];
    combinedRaw.forEach((p) => {
      if (p.low === undefined || p.high === undefined) return;
      const conf = p.confirm_time ?? p.t1 ?? 0;
      if (conf > curTime) return;
      const kind = p.kind || 'bull_ob';
      const isSwing = kind === 'swing_hi' || kind === 'swing_lo';
      const isStruct = kind === 'struct_hh' || kind === 'struct_ll';
      const isFvg = kind === 'bull_fvg' || kind === 'bear_fvg';
      const isEvent = isSwing || isStruct || kind === 'mss_bull' || kind === 'mss_bear' || String(p.label || '').includes('Sweep');
      const hasEnded = !!(p.end_time && p.end_time <= curTime);
      if (p.retire_on_end && hasEnded) return;
      const idx1 = timeToLogicalIdx(candles, p.t1, tfSec);
      const idx2 = isSwing ? idx1 : (hasEnded ? timeToLogicalIdx(candles, p.end_time, tfSec) : (lastIdx + 4));
      if (idx2 < -2) return;
      zones.push({
        idx1, idx2, low: Number(p.low), high: Number(p.high), kind,
        label: p.label || '', is_temp: !!p.is_temp, mitigated: !isEvent && !isFvg && hasEnded,
      });
    });
    ltState.zonesPrim.setZones(zones);

    // Build live open + recent closed trade RR boxes
    const posList = [];
    if (filters.showTrades) {
      (openPositions || []).forEach((op) => {
        if (!op.entry_price || !op.sl || !op.tp) return;
        const tUnix = Number(op.open_time_unix || curTime);
        posList.push({
          idx1: Math.max(0, timeToLogicalIdx(candles, tUnix, tfSec)),
          idx2: lastIdx + 4,
          entry: Number(op.entry_price),
          sl: Number(op.sl),
          tp: Number(op.tp),
          direction: op.direction,
          pnl: Number(op.floating_pnl || 0),
          isOpen: true,
        });
      });
      const minT = candles[0].time;
      (closedTrades || []).slice(0, 15).forEach((tr) => {
        if (!tr.entry_price || !tr.sl_price || !tr.tp_price) return;
        const tOpen = Math.floor(Date.parse(tr.opened_at || tr.closed_at) / 1000);
        const tClose = Math.floor(Date.parse(tr.closed_at) / 1000);
        if (!Number.isFinite(tOpen) || tClose < minT) return;
        posList.push({
          idx1: Math.max(0, timeToLogicalIdx(candles, tOpen, tfSec)),
          idx2: Math.max(1, timeToLogicalIdx(candles, tClose, tfSec)),
          entry: Number(tr.entry_price),
          sl: Number(tr.sl_price),
          tp: Number(tr.tp_price),
          direction: tr.direction,
          pnl: Number(tr.pnl || 0),
          isOpen: false,
        });
      });
    }
    ltState.posPrim.setPositions(posList);

    if (symbolChanged || ltState.lastCount === 0) {
      ltState.chart.timeScale().scrollToRealTime();
    }
    ltState.lastSymbol = lt.symbol;
    ltState.lastTf = lt.timeframe;
    ltState.lastCount = candles.length;
  }

  function resize() {
    const container = document.getElementById('ac-tracking-chart');
    if (ltState.chart && container && container.clientWidth > 50) {
      ltState.chart.applyOptions({ width: container.clientWidth, height: container.clientHeight || 460 });
    }
  }

  function resetView() {
    ltState.lastSymbol = null;
    if (ltState.chart) ltState.chart.timeScale().scrollToRealTime();
  }

  window.LiveTrackingChart = {
    render: renderLiveTrackingChart,
    resize,
    resetView,
  };
})();
