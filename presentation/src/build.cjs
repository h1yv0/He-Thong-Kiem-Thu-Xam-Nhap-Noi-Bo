const fs = require('node:fs/promises');
const path = require('node:path');
const JSZip = require('jszip');
const { deck, records } = require('./design.cjs');
require('./slides.cjs');

const output = path.resolve(__dirname, '..');
const heading = (record, index) => `## ${String(index + 1).padStart(2, '0')} · ${record.title}`;
const evidence = record => record.sources.map(source => `- \`${source}\``).join('\n');

function escapeXml(value) {
  return value.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
}

function noteParagraph(text, role) {
  const list = role === 'bullet'
    ? '<a:pPr marL="228600" indent="-114300"><a:buChar char="•"/></a:pPr>'
    : '<a:pPr><a:buNone/></a:pPr>';
  const weight = role === 'heading' ? ' b="1"' : '';
  const run = text ? `<a:r><a:rPr lang="vi-VN" sz="1200"${weight}><a:latin typeface="Segoe UI"/></a:rPr><a:t>${escapeXml(text)}</a:t></a:r>` : '';
  return `<a:p>${list}${run}<a:endParaRPr lang="vi-VN" sz="1200"/></a:p>`;
}

async function writePackage(destination) {
  const archive = await JSZip.loadAsync(await deck.write({ outputType: 'nodebuffer' }));
  let contentTypes = await archive.file('[Content_Types].xml').async('string');
  // Some PptxGenJS releases declare a slide master per slide while writing only one master.
  contentTypes = contentTypes.replace(/<Override PartName="\/(ppt\/slideMasters\/slideMaster\d+\.xml)"[^>]*\/>/g,
    (entry, part) => archive.file(part) ? entry : '');
  archive.file('[Content_Types].xml', contentTypes);

  for (const [index, record] of records.entries()) {
    const name = `ppt/notesSlides/notesSlide${index + 1}.xml`;
    const original = await archive.file(name).async('string');
    const notes = [
      noteParagraph('Ghi chú thuyết trình', 'heading'),
      ...record.notes.map(note => noteParagraph(note, 'bullet')),
      noteParagraph(''), noteParagraph(''),
      noteParagraph('Nguồn trong dự án', 'heading'),
      ...record.sources.map(source => noteParagraph(source, 'bullet')),
    ].join('');
    const body = /(<p:ph type="body" idx="1"\/>[\s\S]*?<a:lstStyle\/>)[\s\S]*?(<\/p:txBody>)/;
    if (!body.test(original)) throw new Error(`Notes placeholder missing in slide ${index + 1}`);
    archive.file(name, original.replace(body, (_, start, end) => start + notes + end));
  }
  await fs.writeFile(destination, await archive.generateAsync({ type: 'nodebuffer', compression: 'DEFLATE' }));
}

async function build() {
  if (records.length !== 15) throw new Error('Expected exactly 15 slides.');
  if (records.some(({ title }) => title.endsWith('.'))) throw new Error('Remove terminal punctuation from titles.');
  const plan = records.map((record, index) =>
    `${heading(record, index)}\n\n${record.objective}. ${record.visual}.\n\n${record.notes.join('\n\n')}\n\n${evidence(record)}`
  ).join('\n\n');
  const trace = records.map((record, index) =>
    `${heading(record, index)}\n\n${record.objective}\n\n${evidence(record)}`
  ).join('\n\n');
  await fs.writeFile(path.join(output, 'SLIDE_PLAN.md'), `# Kịch bản 15 slide\n\n${plan}\n`, 'utf8');
  await fs.writeFile(path.join(output, 'SOURCE_TRACEABILITY.md'),
    `# Đối chiếu slide với mã nguồn\n\nMốc đối chiếu b1618e7. Đường dẫn tính từ gốc kho mã nguồn. Tên sau \`::\` là thành phần hoặc phương thức. Phần ghi chú của mỗi slide lưu cùng các nguồn này. Các giới hạn của bằng chứng được nêu trong PROJECT_ANALYSIS.md.\n\n${trace}\n`, 'utf8');
  const destination = process.argv[2] ?? path.join(output, 'Internal_Security_Testing_System.pptx');
  await writePackage(destination);
}

build().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
