<?php

final class AccountWorkbook
{
    public const HEADERS = ['username', 'full_name', 'email', 'role_code', 'department'];
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    public static function download(string $name, array $headers, array $rows): void
    {
        $base = self::tempFile();
        try {
            $path = $base . '.zip';
            $zip = new PharData($path, 0, null, Phar::ZIP);
            $zip['[Content_Types].xml'] = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
            $zip['_rels/.rels'] = self::relationship('officeDocument', 'xl/workbook.xml');
            $zip['xl/_rels/workbook.xml.rels'] = self::relationship('worksheet', 'worksheets/sheet1.xml');
            $zip['xl/workbook.xml'] = '<workbook xmlns="' . self::NS . '" xmlns:r="' . self::REL
                . '"><sheets><sheet name="Accounts" sheetId="1" r:id="rId1"/></sheets></workbook>';

            $xml = new XMLWriter();
            $xml->openMemory();
            $xml->startElementNS(null, 'worksheet', self::NS);
            $xml->startElement('sheetData');
            self::writeRow($xml, 1, $headers);
            foreach ($rows as $index => $row) {
                self::writeRow($xml, $index + 2, array_map(static fn(string $key) => $row[$key] ?? '', $headers));
            }
            $xml->endElement();
            $xml->endElement();
            $zip['xl/worksheets/sheet1.xml'] = $xml->outputMemory();
            unset($zip);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            header('Cache-Control: no-store');
            readfile($path);
        } finally {
            self::removeTemp($base);
        }
    }

    public static function readUpload(array $file): array
    {
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK
            || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])
            || !is_string($file['name'] ?? null) || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'xlsx'
            || ($file['size'] ?? PHP_INT_MAX) > 2 * 1024 * 1024) {
            throw new DomainException('Chọn một tệp Excel .xlsx tối đa 2 MB.');
        }

        $base = self::tempFile();
        try {
            if (!copy($file['tmp_name'], $base . '.zip')) {
                throw new RuntimeException('Không thể đọc tệp tải lên.');
            }
            $zip = new PharData($base . '.zip', 0, null, Phar::ZIP);
            $strings = [];
            if (isset($zip['xl/sharedStrings.xml'])) {
                $shared = self::part($zip, 'xl/sharedStrings.xml');
                foreach ($shared->query('/m:sst/m:si') as $item) {
                    $strings[] = self::text($shared, './m:t | ./m:r/m:t', $item);
                }
            }
            $sheet = self::part($zip, 'xl/worksheets/sheet1.xml');
            $rows = [];
            foreach ($sheet->query('/m:worksheet/m:sheetData/m:row') as $row) {
                $number = (int) $row->getAttribute('r');
                $values = array_fill(0, count(self::HEADERS), '');
                foreach ($sheet->query('./m:c', $row) as $cell) {
                    if ($sheet->query('./m:f', $cell)->length > 0) {
                        throw new DomainException("Dòng {$number} chứa công thức. Hãy dán dưới dạng giá trị.");
                    }
                    $value = match ($cell->getAttribute('t')) {
                        'inlineStr' => self::text($sheet, './m:is/m:t | ./m:is/m:r/m:t', $cell),
                        's' => $strings[(int) $sheet->evaluate('string(./m:v)', $cell)] ?? '',
                        default => $sheet->evaluate('string(./m:v)', $cell),
                    };
                    if (!preg_match('/^([A-E])[1-9][0-9]*$/D', $cell->getAttribute('r'), $col)) {
                        if (trim($value) === '') continue;
                        throw new DomainException("Dòng {$number} có cột ngoài mẫu nhập.");
                    }
                    $values[ord($col[1]) - ord('A')] = trim($value);
                }
                if ($number === 1 || $values !== array_fill(0, count(self::HEADERS), '')) {
                    $rows[$number] = $values;
                    if (count($rows) > 201) throw new DomainException('Mỗi lần nhập tối đa 200 tài khoản.');
                }
            }
            if (($rows[1] ?? null) !== self::HEADERS) {
                throw new DomainException('Cột dữ liệu không đúng. Hãy dùng tệp mẫu nhập tài khoản.');
            }
            unset($rows[1]);
            if ($rows === []) throw new DomainException('Tệp chưa có tài khoản để nhập.');
            return $rows;
        } catch (UnexpectedValueException $error) {
            throw new DomainException('Tệp Excel không đọc được. Hãy dùng tệp mẫu .xlsx.', 0, $error);
        } finally {
            unset($zip);
            self::removeTemp($base);
        }
    }

    private static function part(PharData $zip, string $name): DOMXPath
    {
        if (!isset($zip[$name]) || $zip[$name]->getSize() > 4 * 1024 * 1024) {
            throw new DomainException('Tệp thiếu trang dữ liệu hoặc trang dữ liệu vượt giới hạn.');
        }
        $content = $zip[$name]->getContent();
        $doc = new DOMDocument();
        if (str_contains($content, "\0") || stripos($content, '<!DOCTYPE') !== false
            || !@$doc->loadXML($content, LIBXML_NONET)) {
            throw new DomainException('Tệp Excel chứa dữ liệu không hợp lệ.');
        }
        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('m', self::NS);
        return $xpath;
    }

    private static function text(DOMXPath $xpath, string $selector, DOMNode $node): string
    {
        $value = '';
        foreach ($xpath->query($selector, $node) as $text) $value .= $text->textContent;
        return $value;
    }

    private static function relationship(string $type, string $target): string
    {
        return '<Relationships xmlns="' . self::PACKAGE_REL . '"><Relationship Id="rId1" Type="'
            . self::REL . '/' . $type . '" Target="' . $target . '"/></Relationships>';
    }

    private static function writeRow(XMLWriter $xml, int $number, array $values): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $number);
        foreach ($values as $index => $value) {
            $xml->startElement('c');
            $xml->writeAttribute('r', chr(ord('A') + $index) . $number);
            $xml->writeAttribute('t', 'inlineStr');
            $xml->startElement('is');
            $xml->startElement('t');
            $xml->writeAttribute('xml:space', 'preserve');
            $xml->text(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '');
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
    }

    private static function tempFile(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'accounts-');
        if ($file === false) throw new RuntimeException('Không thể tạo tệp Excel tạm.');
        return $file;
    }

    private static function removeTemp(string $base): void
    {
        if (is_file($base . '.zip')) unlink($base . '.zip');
        unlink($base);
    }
}
