"""Verify the saved PPTX against its rendered PDF and build a contact sheet."""

from pathlib import Path
import re
import subprocess
import unicodedata
from xml.etree import ElementTree as ET
from zipfile import ZipFile

from PIL import Image, ImageDraw


ROOT = Path(__file__).resolve().parent.parent
STEM = "Internal_Security_Testing_System"
NS = {
    "p": "http://schemas.openxmlformats.org/presentationml/2006/main",
    "a": "http://schemas.openxmlformats.org/drawingml/2006/main",
}


def compact(text):
    return re.sub(r"\s+", "", unicodedata.normalize("NFC", text))


def xml_text(element):
    return [part.text or "" for part in element.findall(".//a:t", NS)]


def check_presentation():
    pdf_text = subprocess.check_output(
        ["pdftotext", "-enc", "UTF-8", "-layout", str(ROOT / f"{STEM}.pdf"), "-"]
    ).decode("utf-8").split("\f")
    assert len([page for page in pdf_text if page.strip()]) == 15
    misses = []
    shapes = tables = lines = 0
    with ZipFile(ROOT / f"{STEM}.pptx") as package:
        assert package.testzip() is None
        slide_paths = [name for name in package.namelist() if re.fullmatch(r"ppt/slides/slide\d+\.xml", name)]
        assert len(slide_paths) == 15
        presentation = ET.fromstring(package.read("ppt/presentation.xml"))
        size = presentation.find("p:sldSz", NS)
        max_x, max_y = (int(size.get(attr)) for attr in ("cx", "cy"))
        assert abs(max_x - 12_192_000) <= 100 and max_y == 6_858_000
        notes_words = []
        for index in range(1, 16):
            content = ET.fromstring(package.read(f"ppt/slides/slide{index}.xml"))
            assert not content.findall(".//p:pic", NS), f"Slide {index} has image artwork"
            shapes += len(content.findall(".//p:sp", NS))
            tables += len(content.findall(".//a:tbl", NS))
            lines += len(content.findall(".//a:tailEnd[@type='triangle']", NS))
            for transform in content.findall(".//a:xfrm", NS) + content.findall(".//p:xfrm", NS):
                offset = transform.find("a:off", NS)
                extent = transform.find("a:ext", NS)
                if offset is None or extent is None:
                    continue
                x, y = (int(offset.get(attr)) for attr in ("x", "y"))
                w, h = (int(extent.get(attr)) for attr in ("cx", "cy"))
                assert min(x, y, w, h) >= 0 and x + w <= max_x + 100 and y + h <= max_y + 100, (index, x, y, w, h)
            rendered = compact(pdf_text[index - 1])
            for part in xml_text(content):
                if len(compact(part)) >= 3 and compact(part) not in rendered:
                    misses.append((index, part))
            notes = ET.fromstring(package.read(f"ppt/notesSlides/notesSlide{index}.xml"))
            notes_content = " ".join(xml_text(notes))
            assert "Ghi chú thuyết trình" in notes_content and "Nguồn trong dự án" in notes_content
            cues = notes_content.split("Ghi chú thuyết trình", 1)[1].split("Nguồn trong dự án", 1)[0]
            notes_words.append(len(cues.split()))
    print(f"15 slides, {shapes} editable shapes/text objects, {tables} native tables, {lines} arrowheads")
    print(f"Speaker cues per slide: {min(notes_words)}–{max(notes_words)} words, {sum(notes_words)} total")
    print("PDF text extraction differences (inspect wrapped layout manually):", misses)


def montage():
    paths = sorted((ROOT / "previews").glob("slide-*.png"))
    assert len(paths) == 15
    thumb_w, thumb_h, gutter = 500, 281, 20
    contact = Image.new("RGB", (3 * thumb_w + 4 * gutter, 5 * (thumb_h + 32) + gutter), "#e2e8f0")
    draw = ImageDraw.Draw(contact)
    for i, path in enumerate(paths):
        x = gutter + (i % 3) * (thumb_w + gutter)
        y = gutter + (i // 3) * (thumb_h + 32)
        with Image.open(path) as page:
            thumb = page.resize((thumb_w, thumb_h), Image.Resampling.LANCZOS)
            contact.paste(thumb, (x, y))
        draw.text((x, y + thumb_h + 4), f"{i + 1:02d}", fill="#0f172a")
    contact.save(ROOT / "previews" / "contact-sheet.png")


if __name__ == "__main__":
    check_presentation()
    montage()
