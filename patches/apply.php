<?php
// Lokale Fixes für Upstream-Fehler, die noch nicht in OpenNIT behoben sind.
// Jeder Fix ersetzt genau eine bekannte Stelle. Findet er sie nicht (Upstream hat den
// Code geändert oder den Fehler selbst behoben), gibt er nur einen Hinweis aus und der
// Build läuft weiter – dann den Fix prüfen und ggf. entfernen.
// Aufruf: php apply.php <APP_DIR>

$app = rtrim($argv[1] ?? '/var/www/opennit', '/');

// Derzeit keine offenen Fixes. Neue Einträge nach diesem Schema:
// ['id' => '…', 'file' => 'src/…', 'old' => '…', 'new' => '…'],
// Entfernt: mcp-ping-stdclass (MCP "ping" -> HTTP 500), upstream behoben in OpenNIT 2.4.0.
$fixes = [];

$fehler = 0;
foreach ($fixes as $f) {
    $pfad = "$app/{$f['file']}";
    $code = @file_get_contents($pfad);
    if ($code === false) {
        echo "patch {$f['id']}: {$f['file']} fehlt – übersprungen\n";
        continue;
    }
    if (str_contains($code, "opennit-docker fix {$f['id']}")) {
        echo "patch {$f['id']}: schon angewendet\n";
        continue;
    }
    if (substr_count($code, $f['old']) !== 1) {
        echo "patch {$f['id']}: Stelle nicht (eindeutig) gefunden – Upstream geändert? Fix prüfen\n";
        continue;
    }
    file_put_contents($pfad, str_replace($f['old'], $f['new'], $code));
    exec('php -l ' . escapeshellarg($pfad) . ' 2>&1', $out, $rc);
    if ($rc !== 0) {
        echo "patch {$f['id']}: Syntaxfehler nach Patch\n" . implode("\n", $out) . "\n";
        $fehler++;
        continue;
    }
    echo "patch {$f['id']}: angewendet\n";
}
exit($fehler ? 1 : 0);
