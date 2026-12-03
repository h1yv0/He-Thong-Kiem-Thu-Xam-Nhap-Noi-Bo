const PptxGenJS = require('pptxgenjs');

const deck = new PptxGenJS();
deck.layout = 'LAYOUT_WIDE';
deck.lang = 'vi-VN';
deck.title = 'Hệ thống quản lý kiểm thử nội bộ';
deck.subject = 'System Analysis & Design';
deck.theme = { headFontFace: 'Segoe UI', bodyFontFace: 'Segoe UI', lang: 'vi-VN' };

const C = {
  navy: '0B1220', panel: '111C2E', surface: '172D45', blue: '38BDF8',
  teal: '2DD4BF', white: 'F1F5F9', muted: '94A3B8', paper: 'F8FAFC',
  ink: '0F172A', slate: '475569', amber: 'F59E0B', red: 'EF4444',
  green: '22C55E', line: 'CBD5E1', pale: 'E0F2FE', mint: 'CCFBF1',
  paleRed: 'FEE2E2', paleAmber: 'FEF3C7', deepBlue: '075985',
  deepRed: '991B1B', deepTeal: '115E59', deepAmber: '92400E',
};
const S = deck.ShapeType;
const W = 13.3333333333;
const H = 7.5;
const M = .6;
const records = [];

function txt(slide, value, x, y, w, h, opt = {}) {
  const { size = 17, color = slide.dark ? C.white : C.ink, ...rest } = opt;
  slide.addText(value, { x, y, w, h, fontFace: 'Segoe UI', fontSize: size,
    color, margin: 0, valign: 'mid', wrap: true, lang: 'vi-VN', ...rest });
}

function rect(slide, x, y, w, h, fill, stroke = fill, opt = {}) {
  const { dash, width = .8, type = S.rect } = opt;
  slide.addShape(type, { x, y, w, h, fill: { color: fill },
    line: { color: stroke, width, dashType: dash } });
}

function line(slide, x1, y1, x2, y2, opt = {}) {
  const { color = slide.dark ? C.muted : C.slate, arrow = false, dash, width = 1.25 } = opt;
  slide.addShape(S.line, { x: Math.min(x1, x2), y: Math.min(y1, y2),
    w: Math.abs(x2 - x1), h: Math.abs(y2 - y1), flipH: x2 < x1, flipV: y2 < y1,
    line: { color, width, dashType: dash, endArrowType: arrow ? 'triangle' : undefined } });
}

function path(slide, points, opt = {}) {
  points.slice(1).forEach(([x, y], i) =>
    line(slide, ...points[i], x, y, { ...opt, arrow: i === points.length - 2 }));
}

function node(slide, x, y, w, h, title, sub = '', opt = {}) {
  const { fill = slide.dark ? C.surface : 'FFFFFF',
    stroke = slide.dark ? '35556C' : C.line, size = 17, type, fg, subSize = 14 } = opt;
  rect(slide, x, y, w, h, fill, stroke, { type });
  const textColor = fg ?? (slide.dark ? C.white : C.ink);
  if (sub) {
    txt(slide, title, x+.13, y+h*.12, w-.26, h*.36, { size, bold: true, align: 'center', color: textColor });
    txt(slide, sub, x+.14, y+h*.51, w-.28, h*.37, {
      size: subSize, align: 'center', color: slide.dark ? C.muted : C.slate,
    });
  } else {
    txt(slide, title, x+.09, y+.04, w-.18, h-.08, { size, bold: true, align: 'center', color: textColor });
  }
}

function tag(slide, label, x, y, w, opt = {}) {
  txt(slide, label, x, y, w, .29, { size: 12, bold: true,
    color: slide.dark ? C.blue : C.deepBlue, ...opt });
}

function band(slide, label, { y = 6.36, fill = slide.dark ? C.panel : C.pale, size = 15 } = {}) {
  rect(slide, M, y, W - 2*M, .49, fill);
  txt(slide, label, M+.18, y+.03, W-2*M-.36, .43, { size, color: slide.dark ? C.white : C.ink });
}

deck.defineSlideMaster({
  title: 'LIGHT', background: { color: C.paper },
  objects: [{ line: { x: M, y: 7.01, w: W-2*M, h: 0, line: { color: C.line, width: .7 } } }],
  slideNumber: { x: 12.08, y: 7.08, w: .59, h: .2, align: 'right', color: C.slate, fontFace: 'Segoe UI', fontSize: 10, margin: 0 },
});
deck.defineSlideMaster({
  title: 'DARK', background: { color: C.navy },
  objects: [{ line: { x: M, y: 7.01, w: W-2*M, h: 0, line: { color: '35556C', width: .7 } } }],
  slideNumber: { x: 12.08, y: 7.08, w: .59, h: .2, align: 'right', color: C.muted, fontFace: 'Segoe UI', fontSize: 10, margin: 0 },
});
deck.defineSlideMaster({ title: 'COVER', background: { color: C.navy } });

function slide(section, title, sub, { dark = false, cover = false, visual, objective, notes, sources }) {
  const page = deck.addSlide({ masterName: cover ? 'COVER' : dark ? 'DARK' : 'LIGHT' });
  page.dark = dark;
  records.push({ section, title, visual, objective, notes, sources });
  if (!cover) {
    tag(page, section, M, .48, 11.9);
    txt(page, title, M, .86, W-2*M, .58, { size: 32, bold: true, objectName: 'Title' });
    if (sub) txt(page, sub, M, 1.54, W-2*M, .46, {
      size: 17, color: dark ? C.muted : C.slate, valign: 'top', objectName: 'Subtitle',
    });
  }
  page.addNotes('Speaker notes');
  return page;
}

function rowTable(slide, headers, rows, widths, { y = 2.18, rowH = .56, size = 15, verticalMargin = 3 } = {}) {
  const header = headers.map(text => ({ text, options: { fill: C.surface, color: C.white, bold: true } }));
  const body = rows.map((row, i) => row.map((value, j) => {
    const symbols = { 'Có': [C.mint, C.deepTeal], 'ĐK': [C.paleAmber, C.deepAmber], '—': [C.paper, C.slate] };
    const semantic = j > 0 ? symbols[value] : undefined;
    const [fill, color] = semantic ?? [i % 2 ? 'EFF4F9' : 'FFFFFF', C.ink];
    return { text: value, options: { fill, color, bold: j === 0 || !!semantic } };
  }));
  slide.addTable([header, ...body], { x: M, y, colW: widths, rowH, fontSize: size,
    fontFace: 'Segoe UI', valign: 'ctr', margin: [verticalMargin, 8, verticalMargin, 8], autoPage: false,
    border: { type: 'solid', color: C.line, pt: .55 } });
}

module.exports = { deck, C, S, W, H, M, records, slide, txt, rect, line, path, node, tag, band, rowTable };
