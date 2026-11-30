<?php
/**
 * Bộ kiểm thử không phụ thuộc thư viện ngoài (không cần PHPUnit/DB).
 * Chạy:  php tests/run.php        (APP_ROOT=/đường/dẫn/app nếu mã nguồn ở nơi khác)
 * Toàn bộ dữ liệu là dữ liệu giả: IP thuộc dải tài liệu RFC 5737, domain CORP.LOCAL/example.com.
 */
declare(strict_types=1);

error_reporting(E_ALL);

$root = getenv('APP_ROOT') ?: dirname(__DIR__);

function locate(string $class, string $root): string
{
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $p = $f->getPathname();
        if ($f->getFilename() === $class . '.php'
            && !str_contains($p, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)
            && !str_contains($p, DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR)) {
            return $p;
        }
    }
    fwrite(STDERR, "Không tìm thấy {$class}.php dưới {$root}\n");
    exit(2);
}

// Chỉ dùng stub khi chạy ngoài framework; trong app thật lớp Controller thật được ưu tiên.
if (!class_exists('Controller')) {
    class Controller {}
}
foreach (['NucleiResultReader', 'ScopeMatcher', 'DiscoveryImportController'] as $c) {
    require_once locate($c, $root);
}

$passed = 0;
$failed = [];
$tmp = [];

function check(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  PASS  {$name}\n";
    } catch (Throwable $e) {
        $failed[] = $name;
        echo "  FAIL  {$name}\n        " . get_class($e) . ': ' . $e->getMessage() . "\n";
    }
}

function eq($expected, $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($msg ? $msg . ': ' : '') . 'expected ' . json_encode($expected, JSON_UNESCAPED_UNICODE)
            . ' got ' . json_encode($actual, JSON_UNESCAPED_UNICODE));
    }
}

/** Hàm phải ném $class và thông báo chứa $needle. */
function throws(callable $fn, string $class, string $needle = ''): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!($e instanceof $class)) {
            throw new RuntimeException("expected {$class}, got " . get_class($e) . ': ' . $e->getMessage());
        }
        if ($needle !== '' && !str_contains($e->getMessage(), $needle)) {
            throw new RuntimeException("message '{$e->getMessage()}' lacks '{$needle}'");
        }
        return;
    }
    throw new RuntimeException("expected {$class}, nothing thrown");
}

function fixture(string $content): string
{
    global $tmp;
    $p = tempnam(sys_get_temp_dir(), 'fx');
    file_put_contents($p, $content);
    $tmp[] = $p;
    return $p;
}

function nuclei(string $name = 'Fake Panel', string $sev = 'high', array $extra = []): string
{
    return json_encode(array_merge(
        ['template-id' => 'fake-panel', 'info' => ['name' => $name, 'severity' => $sev],
         'host' => '192.0.2.10', 'matched-at' => 'http://192.0.2.10:8080/login'],
        $extra
    ), JSON_UNESCAPED_UNICODE);
}

$IAE = InvalidArgumentException::class;

echo "\n[NucleiResultReader]\n";

check('đọc JSONL hợp lệ, bỏ dòng trống, chấp nhận CRLF', function () {
    $r = NucleiResultReader::readFile(fixture(nuclei('A') . "\r\n\r\n" . nuclei('B', 'LOW') . "\r\n"));
    eq(2, count($r));
    eq(['title' => 'A', 'severity' => 'HIGH', 'target' => 'http://192.0.2.10:8080/login'], $r[0]);
    eq('LOW', $r[1]['severity']);
});
check('dòng cuối không có ký tự xuống dòng', function () {
    eq(1, count(NucleiResultReader::readFile(fixture(nuclei()))));
});
check('ưu tiên matched-at hơn host', function () {
    eq('http://192.0.2.10:8080/login', NucleiResultReader::readFile(fixture(nuclei()))[0]['target']);
});
check('chỉ có host thì dùng host', function () {
    $l = json_encode(['info' => ['name' => 'N', 'severity' => 'low'], 'host' => '198.51.100.7']);
    eq('198.51.100.7', NucleiResultReader::readFile(fixture($l))[0]['target']);
});
check('matched-at rỗng thì rơi về host', function () {
    $l = nuclei('N', 'low', ['matched-at' => '  ']);
    eq('192.0.2.10', NucleiResultReader::readFile(fixture($l))[0]['target']);
});
check('severity chuẩn hóa chữ hoa và khoảng trắng', function () {
    eq('MEDIUM', NucleiResultReader::readFile(fixture(nuclei('N', ' Medium ')))[0]['severity']);
});
check('severity unknown của Nuclei quy về INFO', function () {
    eq('INFO', NucleiResultReader::readFile(fixture(nuclei('N', 'unknown')))[0]['severity']);
});
check('severity ngoài danh sách bị từ chối kèm số dòng', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture(nuclei() . "\n" . nuclei('N', 'banana'))), $IAE, 'Dòng 2');
});
check('BOM UTF-8 được bỏ qua', function () {
    eq(1, count(NucleiResultReader::readFile(fixture("\xEF\xBB\xBF" . nuclei() . "\n"))));
});
check('UTF-16 bị từ chối với thông báo rõ', function () use ($IAE) {
    $utf16 = "\xFF\xFE";
    foreach (str_split(nuclei() . "\n") as $ch) {
        $utf16 .= $ch . "\0";
    }
    throws(fn() => NucleiResultReader::readFile(fixture($utf16)), $IAE, 'UTF-16');
});
check('mảng JSON thay vì JSONL bị từ chối với gợi ý -jsonl', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture('[' . nuclei() . ']')), $IAE, '-jsonl');
});
check('dòng không phải JSON báo đúng số dòng', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture(nuclei() . "\n{not json\n")), $IAE, 'Dòng 2');
});
check('byte UTF-8 hỏng bị từ chối', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture("{\"info\":{\"name\":\"\xC3\x28\",\"severity\":\"low\"},\"host\":\"h\"}")), $IAE, 'Dòng 1');
});
check('dòng là số/null/chuỗi không có info bị từ chối', function () use ($IAE) {
    foreach (['123', 'null', '"x"', '{}', '{"info":"x"}'] as $l) {
        throws(fn() => NucleiResultReader::readFile(fixture($l)), $IAE, 'Dòng 1');
    }
});
check('thiếu tên / thiếu tài sản / severity không phải chuỗi', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture(json_encode(['info' => ['name' => ' ', 'severity' => 'low'], 'host' => 'h']))), $IAE, 'thiếu tên');
    throws(fn() => NucleiResultReader::readFile(fixture(json_encode(['info' => ['name' => 'n', 'severity' => 'low']]))), $IAE, 'thiếu tên');
    throws(fn() => NucleiResultReader::readFile(fixture(json_encode(['info' => ['name' => 'n', 'severity' => 3], 'host' => 'h']))), $IAE, 'thiếu tên');
});
check('ký tự điều khiển trong tên hoặc tài sản bị từ chối', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture(nuclei("a\x00b"))), $IAE, 'ký tự điều khiển');
    throws(fn() => NucleiResultReader::readFile(fixture(nuclei('n', 'low', ['matched-at' => "h\x07"]))), $IAE, 'ký tự điều khiển');
    throws(fn() => NucleiResultReader::readFile(fixture(nuclei("line1\nline2"))), $IAE, 'ký tự điều khiển');
});
check('tên tiếng Việt có dấu giữ nguyên', function () {
    eq('Lộ thông tin quản trị', NucleiResultReader::readFile(fixture(nuclei('Lộ thông tin quản trị')))[0]['title']);
});
check('tài sản đúng 2048 ký tự được nhận, 2049 bị từ chối', function () use ($IAE) {
    $ok = 'http://x/' . str_repeat('a', 2048 - 9);
    eq(2048, strlen(NucleiResultReader::readFile(fixture(nuclei('n', 'low', ['matched-at' => $ok])))[0]['target']));
    throws(fn() => NucleiResultReader::readFile(fixture(nuclei('n', 'low', ['matched-at' => $ok . 'a']))), $IAE, '2048');
});
check('đúng 500 kết quả được nhận, 501 bị từ chối', function () use ($IAE) {
    $line = nuclei() . "\n";
    eq(500, count(NucleiResultReader::readFile(fixture(str_repeat($line, 500)))));
    throws(fn() => NucleiResultReader::readFile(fixture(str_repeat($line, 501))), $IAE, '500');
});
check('tệp rỗng, chỉ có dòng trống, chỉ có BOM', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture('')), $IAE, '2 MB');
    throws(fn() => NucleiResultReader::readFile(fixture("\n\n  \n")), $IAE, 'không có kết quả');
    throws(fn() => NucleiResultReader::readFile(fixture("\xEF\xBB\xBF\n")), $IAE, 'không có kết quả');
});
check('tệp vượt 2 MB bị từ chối', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readFile(fixture(str_repeat('x', 2 * 1024 * 1024 + 1))), $IAE, '2 MB');
});
check('readUpload: mã lỗi upload cho thông báo riêng', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readUpload(['error' => UPLOAD_ERR_INI_SIZE, 'tmp_name' => '']), $IAE, '2 MB');
    throws(fn() => NucleiResultReader::readUpload(['error' => UPLOAD_ERR_NO_FILE, 'tmp_name' => '']), $IAE, 'chọn tệp');
    throws(fn() => NucleiResultReader::readUpload(['error' => UPLOAD_ERR_PARTIAL, 'tmp_name' => '']), $IAE, 'hợp lệ');
});
check('readUpload: đường dẫn không phải tệp tải lên (vd /etc/passwd) bị từ chối', function () use ($IAE) {
    throws(fn() => NucleiResultReader::readUpload(['error' => UPLOAD_ERR_OK, 'tmp_name' => '/etc/passwd']), $IAE, 'hợp lệ');
    throws(fn() => NucleiResultReader::readUpload(['error' => UPLOAD_ERR_OK, 'tmp_name' => fixture(nuclei())]), $IAE, 'hợp lệ');
    throws(fn() => NucleiResultReader::readUpload([]), $IAE, 'hợp lệ');
});

echo "\n[ScopeMatcher]\n";

$scopes = [
    ['scope_id' => 1, 'target' => '192.0.2.10', 'is_excluded' => 0, 'is_locked' => 1],
    ['scope_id' => 2, 'target' => '192.0.2.20', 'is_excluded' => 0, 'is_locked' => 0],
    ['scope_id' => 3, 'target' => '192.0.2.30', 'is_excluded' => 1, 'is_locked' => 1],
    ['scope_id' => 4, 'target' => '192.0.2.40', 'is_excluded' => 0, 'is_locked' => 1],
    ['scope_id' => 5, 'target' => '192.0.2.40', 'is_excluded' => 1, 'is_locked' => 0],
];
check('khớp đúng và đã khóa thì trả scope_id', function () use ($scopes) {
    eq(1, ScopeMatcher::matchingScopeId('192.0.2.10', $scopes));
    eq(1, ScopeMatcher::matchingScopeId("  192.0.2.10 ", $scopes));
});
check('Scope chưa khóa thì không khớp', function () use ($scopes) {
    eq(null, ScopeMatcher::matchingScopeId('192.0.2.20', $scopes));
});
check('Scope bị loại trừ thì không khớp, kể cả khi có mục đã khóa cùng target', function () use ($scopes) {
    eq(null, ScopeMatcher::matchingScopeId('192.0.2.30', $scopes));
    eq(null, ScopeMatcher::matchingScopeId('192.0.2.40', $scopes));
    eq(null, ScopeMatcher::matchingScopeId('192.0.2.40', array_reverse($scopes)));
});
check('target ngoài Scope hoặc danh sách rỗng thì null', function () use ($scopes) {
    eq(null, ScopeMatcher::matchingScopeId('203.0.113.1', $scopes));
    eq(null, ScopeMatcher::matchingScopeId('192.0.2.10', []));
});
check('(đặc tả hành vi hiện tại) so khớp chính xác, phân biệt hoa thường, không tách host khỏi URL', function () use ($scopes) {
    eq(null, ScopeMatcher::matchingScopeId('http://192.0.2.10/', $scopes));
    eq(null, ScopeMatcher::matchingScopeId('192.0.2.10:8080', $scopes));
    eq(null, ScopeMatcher::matchingScopeId('192.0.2.1', $scopes));
    eq(null, ScopeMatcher::matchingScopeId('', $scopes));
    eq(null, ScopeMatcher::matchingScopeId('EXAMPLE.com', [['scope_id' => 9, 'target' => 'example.com', 'is_excluded' => 0, 'is_locked' => 1]]));
});

echo "\n[DiscoveryImportController::parseReport]\n";

$ctl = (new ReflectionClass(DiscoveryImportController::class))->newInstanceWithoutConstructor();
$parse = new ReflectionMethod(DiscoveryImportController::class, 'parseReport');
$run = fn(string $content, string $name, string $source, $target = null) => $parse->invoke($ctl, $content, $name, $source, $target);
$DE = DomainException::class;

$generic = fn(array $o = []) => array_merge(['type' => 'SHARE', 'target' => '192.0.2.10', 'title' => 'backup'], $o);

check('JSON chung hợp lệ', function () use ($run, $generic) {
    $r = $run(json_encode([$generic(), $generic(['type' => 'HOST', 'title' => 'Host 192.0.2.10'])]), 'r.json', 'NETEXEC');
    eq(2, count($r));
    eq(['type' => 'SHARE', 'target' => '192.0.2.10', 'title' => 'backup'], $r[0]);
});
check('JSON có BOM UTF-8 được nhận', function () use ($run, $generic) {
    eq(1, count($run("\xEF\xBB\xBF" . json_encode([$generic()]), 'r.json', 'METASPLOIT')));
});
check('JSON UTF-16 bị từ chối với thông báo rõ', function () use ($run, $DE) {
    throws(fn() => $run("\xFF\xFE[\0]\0", 'r.json', 'BLOODHOUND'), $DE, 'UTF-16');
});
check('JSON hỏng, rỗng, là đối tượng, là chuỗi', function () use ($run, $DE) {
    throws(fn() => $run('{oops', 'r.json', 'IMPACKET'), $DE, 'không phải JSON');
    throws(fn() => $run('', 'r.json', 'IMPACKET'), $DE, 'không phải JSON');
    throws(fn() => $run('{"a":1}', 'r.json', 'IMPACKET'), $DE, 'mảng JSON');
    throws(fn() => $run('"x"', 'r.json', 'IMPACKET'), $DE, 'mảng JSON');
    throws(fn() => $run('[]', 'r.json', 'IMPACKET'), $DE, 'từ 1 đến 250');
});
check('250 ghi nhận được nhận, 251 bị từ chối', function () use ($run, $generic, $DE) {
    eq(250, count($run(json_encode(array_fill(0, 250, $generic())), 'r.json', 'NETEXEC')));
    throws(fn() => $run(json_encode(array_fill(0, 251, $generic())), 'r.json', 'NETEXEC'), $DE, '250');
});
check('JSON lồng quá sâu (>16) bị từ chối', function () use ($run, $DE) {
    throws(fn() => $run(str_repeat('[', 40) . str_repeat(']', 40), 'r.json', 'NETEXEC'), $DE, 'không phải JSON');
});
check('type sai, thiếu target, title rỗng/101 ký tự/ký tự điều khiển/không phải chuỗi', function () use ($run, $generic, $DE) {
    foreach ([
        $generic(['type' => 'NOPE']), $generic(['type' => 5]),
        ['type' => 'SHARE', 'title' => 't'], $generic(['target' => ' ']),
        $generic(['title' => ' ']), $generic(['title' => str_repeat('a', 101)]),
        $generic(['title' => "a\x00b"]), $generic(['title' => "a\nb"]), $generic(['title' => ['x']]),
    ] as $bad) {
        throws(fn() => $run(json_encode([$generic(), $bad], JSON_PARTIAL_OUTPUT_ON_ERROR), 'r.json', 'NETEXEC'), $DE, 'Dòng 2');
    }
    eq(1, count($run(json_encode([$generic(['title' => str_repeat('ế', 100)])]), 'r.json', 'NETEXEC')));
});
check('phần tử mảng không phải đối tượng bị từ chối', function () use ($run, $DE) {
    throws(fn() => $run('[1,"a",null]', 'r.json', 'NETEXEC'), $DE, 'Dòng 1');
});

$bh = fn(array $users, string $type = 'users') => json_encode(['meta' => ['type' => $type], 'data' => $users]);
check('BloodHound users: chuyển thành ACCOUNT, target là domain', function () use ($run, $bh) {
    $r = $run($bh([['Properties' => ['domain' => 'CORP.LOCAL', 'name' => 'ALICE@CORP.LOCAL']]]), 'users.json', 'BLOODHOUND');
    eq([['type' => 'ACCOUNT', 'target' => 'CORP.LOCAL', 'title' => 'ALICE@CORP.LOCAL']], $r);
});
check('BloodHound users: thiếu domain/name, rỗng, quá 250, tên quá 100 ký tự', function () use ($run, $bh, $DE) {
    throws(fn() => $run($bh([['Properties' => ['name' => 'A']]]), 'u.json', 'BLOODHOUND'), $DE, 'thiếu tên hoặc domain');
    throws(fn() => $run($bh([['Properties' => ['domain' => 'D']]]), 'u.json', 'BLOODHOUND'), $DE, 'thiếu tên hoặc domain');
    throws(fn() => $run($bh([]), 'u.json', 'BLOODHOUND'), $DE, 'từ 1 đến 250');
    throws(fn() => $run($bh(array_fill(0, 251, ['Properties' => ['domain' => 'D', 'name' => 'N']])), 'u.json', 'BLOODHOUND'), $DE, '250');
    throws(fn() => $run($bh([['Properties' => ['domain' => 'D', 'name' => str_repeat('n', 101)]]]), 'u.json', 'BLOODHOUND'), $DE, 'Dòng 1');
    throws(fn() => $run('{"meta":{"type":"users"}}', 'u.json', 'BLOODHOUND'), $DE, 'từ 1 đến 250');
});
check('BloodHound loại khác (groups) không bị hiểu nhầm là users', function () use ($run, $bh, $DE) {
    throws(fn() => $run($bh([], 'groups'), 'g.json', 'BLOODHOUND'), $DE, 'mảng JSON');
});

$msf = fn(string $hosts, string $prolog = '<?xml version="1.0" encoding="UTF-8"?>') =>
    $prolog . "\n<MetasploitV4><hosts>{$hosts}</hosts></MetasploitV4>";
$host = fn(string $a) => "<host><address>{$a}</address></host>";
check('Metasploit XML hợp lệ, loại host trùng', function () use ($run, $msf, $host) {
    $r = $run($msf($host('192.0.2.10') . $host('192.0.2.11') . $host('192.0.2.10')), 'x.xml', 'METASPLOIT');
    eq([['type' => 'HOST', 'target' => '192.0.2.10', 'title' => 'Host 192.0.2.10'],
        ['type' => 'HOST', 'target' => '192.0.2.11', 'title' => 'Host 192.0.2.11']], $r);
});
check('Metasploit XML có BOM và khoảng trắng đầu tệp', function () use ($run, $msf, $host) {
    eq(1, count($run("\xEF\xBB\xBF" . $msf($host('198.51.100.5')), 'x.xml', 'METASPLOIT')));
    eq(1, count($run("\xEF\xBB\xBF\r\n  " . $msf($host('198.51.100.5')), 'x.xml', 'METASPLOIT')));
    eq(1, count($run("\n  " . $msf($host('198.51.100.5'), ''), 'x.xml', 'METASPLOIT')));
});
check('Metasploit XML nhận cả IPv6', function () use ($run, $msf, $host) {
    eq('2001:db8::1', $run($msf($host('2001:db8::1')), 'x.xml', 'METASPLOIT')[0]['target']);
});
check('Metasploit XML: DOCTYPE/ENTITY (XXE, billion laughs) bị chặn', function () use ($run, $msf, $host, $DE) {
    $xxe = '<?xml version="1.0"?><!DOCTYPE d [<!ENTITY x SYSTEM "file:///etc/passwd">]><MetasploitV4><hosts><host><address>&x;</address></host></hosts></MetasploitV4>';
    throws(fn() => $run($xxe, 'x.xml', 'METASPLOIT'), $DE, 'DTD');
    $lol = '<?xml version="1.0"?><!DOCTYPE l [<!ENTITY a "aaaa"><!ENTITY b "&a;&a;&a;&a;">]><MetasploitV4><hosts/></MetasploitV4>';
    throws(fn() => $run($lol, 'x.xml', 'METASPLOIT'), $DE, 'DTD');
    throws(fn() => $run($msf($host('192.0.2.1'), '<?xml version="1.0"?><!doctype x>'), 'x.xml', 'METASPLOIT'), $DE, 'DTD');
});
check('Metasploit XML: sai gốc, hỏng, IP sai, 0 host, 251 host, byte NUL, UTF-8 hỏng', function () use ($run, $msf, $host, $DE) {
    throws(fn() => $run('<root/>', 'x.xml', 'METASPLOIT'), $DE, 'MetasploitV4');
    throws(fn() => $run('<MetasploitV4><hosts>', 'x.xml', 'METASPLOIT'), $DE, 'MetasploitV4');
    throws(fn() => $run($msf($host('not-an-ip')), 'x.xml', 'METASPLOIT'), $DE, 'IP hợp lệ');
    throws(fn() => $run($msf($host('999.1.1.1')), 'x.xml', 'METASPLOIT'), $DE, 'IP hợp lệ');
    throws(fn() => $run($msf('<host></host>'), 'x.xml', 'METASPLOIT'), $DE, 'IP hợp lệ');
    throws(fn() => $run($msf(''), 'x.xml', 'METASPLOIT'), $DE, '1 đến 250');
    $many = '';
    for ($i = 0; $i < 251; $i++) {
        $many .= $host('10.0.' . intdiv($i, 250) . '.' . ($i % 250 + 1));
    }
    throws(fn() => $run($msf($many), 'x.xml', 'METASPLOIT'), $DE, '1 đến 250');
    throws(fn() => $run($msf($host("192.0.2.1\0")), 'x.xml', 'METASPLOIT'), $DE, 'UTF-8');
    throws(fn() => $run($msf($host("192.0.2.1\xC3\x28")), 'x.xml', 'METASPLOIT'), $DE, 'UTF-8');
});
check('XML gửi vào nguồn khác METASPLOIT bị coi là JSON hỏng', function () use ($run, $msf, $host, $DE) {
    throws(fn() => $run($msf($host('192.0.2.1')), 'x.xml', 'NETEXEC'), $DE, 'không phải JSON');
});

$nxHead = "SMB         192.0.2.10    445    DC01             ";
$nxLine = function (string $share, string $perm, string $remark = '') use ($nxHead) {
    // Bố cục mà parser hiện tại giả định: cột Share rộng 15, cột Permissions rộng 22.
    return $nxHead . str_pad($share, 15) . ' ' . str_pad($perm, 22) . $remark;
};
$nxTable = fn(array $rows) => implode("\n", array_merge(
    ["SMB         192.0.2.10    445    DC01             [*] Windows Server 2019",
     $nxHead . str_pad('Share', 15) . ' ' . str_pad('Permissions', 22) . 'Remark',
     $nxHead . str_pad('-----', 15) . ' ' . str_pad('-----------', 22) . '------'], $rows)) . "\n";

check('NetExec TXT: đọc danh sách share, bỏ dòng ngoài bảng, loại trùng', function () use ($run, $nxTable, $nxLine) {
    $r = $run($nxTable([$nxLine('ADMIN$', 'READ,WRITE', 'Remote Admin'), $nxLine('Backups', 'READ'), $nxLine('Backups', 'READ'),
        $nxLine('Public Docs', '')]) . "unrelated line\n", 'nx.txt', 'NETEXEC');
    eq(['ADMIN$', 'Backups', 'Public Docs'], array_column($r, 'title'));
    eq(['SHARE'], array_values(array_unique(array_column($r, 'type'))));
    eq('192.0.2.10', $r[0]['target']);
});
check('NetExec LOG: bỏ mã màu ANSI và BOM', function () use ($run, $nxTable, $nxLine) {
    $c = "\xEF\xBB\xBF" . str_replace('SMB ', "\x1b[1m\x1b[34mSMB\x1b[0m ", $nxTable([$nxLine('Data', 'READ')]));
    eq(['Data'], array_column($run($c, 'nx.log', 'NETEXEC'), 'title'));
});
check('NetExec TXT: hai host có bảng xen kẽ vẫn tách đúng target', function () use ($run, $nxTable, $nxLine) {
    $b = str_replace('192.0.2.10', '192.0.2.11', $nxTable([$nxLine('Other', 'READ')]));
    $r = $run($nxTable([$nxLine('One', 'READ')]) . $b, 'nx.txt', 'NETEXEC');
    eq([['192.0.2.10', 'One'], ['192.0.2.11', 'Other']], array_map(fn($i) => [$i['target'], $i['title']], $r));
});
check('NetExec TXT: không có bảng share, UTF-8 hỏng, tên share chứa / hoặc \\ hoặc |, dài >100', function () use ($run, $nxTable, $nxLine, $DE) {
    throws(fn() => $run("SMB 192.0.2.10 445 DC01 [*] banner\n", 'nx.txt', 'NETEXEC'), $DE, 'Không tìm thấy');
    throws(fn() => $run("\xC3\x28", 'nx.txt', 'NETEXEC'), $DE, 'UTF-8');
    throws(fn() => $run($nxTable([$nxLine('a/b', 'READ')]), 'nx.txt', 'NETEXEC'), $DE, 'tên share');
    throws(fn() => $run($nxTable([$nxLine('a|b', 'READ')]), 'nx.txt', 'NETEXEC'), $DE, 'tên share');
});
check('NetExec TXT: quá 250 share bị từ chối', function () use ($run, $nxTable, $nxLine, $DE) {
    $rows = [];
    for ($i = 0; $i < 251; $i++) {
        $rows[] = $nxLine('S' . $i, 'READ');
    }
    throws(fn() => $run($nxTable($rows), 'nx.txt', 'NETEXEC'), $DE, '250');
});
check('Impacket TXT: cần tài sản trong Scope; đọc dạng NAME|TYPE|comment', function () use ($run, $DE) {
    $c = "ADMIN$|DISK (SPECIAL)|Remote Admin\nIPC$|IPC (SPECIAL)|Remote IPC\nshare one|DISK|\nnoise line\nbad|WEIRD|x\n";
    throws(fn() => $run($c, 'imp.txt', 'IMPACKET', null), $DE, 'Impacket');
    throws(fn() => $run($c, 'imp.txt', 'IMPACKET', '   '), $DE, 'Impacket');
    $r = $run($c, 'imp.txt', 'IMPACKET', ' 192.0.2.50 ');
    eq(['ADMIN$', 'IPC$', 'share one'], array_column($r, 'title'));
    eq('192.0.2.50', $r[0]['target']);
});
check('Impacket TXT: tệp không có share hợp lệ', function () use ($run, $DE) {
    throws(fn() => $run("hello\nworld\n", 'imp.txt', 'IMPACKET', '192.0.2.50'), $DE, 'Không tìm thấy');
});
check('phần mở rộng .TXT viết hoa vẫn vào nhánh văn bản; BLOODHOUND .txt vẫn đọc như JSON', function () use ($run, $bh) {
    eq(1, count($run("ADMIN\$|DISK|x\n", 'IMP.TXT', 'IMPACKET', '192.0.2.50')));
    eq(1, count($run($bh([['Properties' => ['domain' => 'D', 'name' => 'N']]]), 'users.txt', 'BLOODHOUND')));
});

foreach ($tmp as $p) {
    @unlink($p);
}
$total = $passed + count($failed);
echo "\nKết quả: {$passed}/{$total} đạt" . ($failed ? ', THẤT BẠI: ' . count($failed) : '') . "\n";
exit($failed ? 1 : 0);
