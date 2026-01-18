<?php
/**
 * ==========================================
 * AUTO FIX TYPO FILE PHP - SISTEM APOTIK
 * ==========================================
 */

$directory = 'D:\\laragon\\www\\sistemapotik\\php-version';

/**
 * typo => benar
 */
$replacements = [
    // suppliers
    'suppliers' => 'suppliers',
    'suppliers' => 'suppliers',
    'suppliers' => 'suppliers',

    // stock_adjustmentsssssss
    'stock_adjustmentssssss' => 'stock_adjustmentsssssss',
    'stock_adjustmentssssss' => 'stock_adjustmentsssssss',
    'stock_adjustmentssssss' => 'stock_adjustmentsssssss',
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Auto Fix Typo - Sistem Apotik</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f8;
    padding: 40px;
}
.container {
    max-width: 900px;
    margin: auto;
    background: #fff;
    border-radius: 8px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,.15);
}
h1 { margin-top: 0 }
.success { background:#d4edda;padding:15px;border-radius:5px;margin-bottom:15px }
.error { background:#f8d7da;padding:15px;border-radius:5px;margin-bottom:15px }
.info { background:#d1ecf1;padding:15px;border-radius:5px;margin-bottom:15px }
.file { background:#f8f9fa;padding:15px;border-radius:5px;margin-bottom:10px }
code { background:#eee;padding:3px 6px;border-radius:4px }
button {
    padding:12px 30px;
    border:none;
    border-radius:6px;
    background:#667eea;
    color:#fff;
    font-size:16px;
    cursor:pointer;
}
</style>
</head>
<body>
<div class="container">

<h1>🔧 Auto Fix Typo File PHP</h1>

<?php
if (isset($_POST['fix'])) {

    $filesScanned = 0;
    $filesFixed   = 0;
    $totalChanges = 0;
    $fixedFiles   = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory)
    );

    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {

            $filesScanned++;
            $path = $file->getPathname();

            $content  = file_get_contents($path);
            $modified = $content;
            $changes  = [];

            foreach ($replacements as $wrong => $correct) {
                if (stripos($modified, $wrong) !== false) {
                    $modified = str_ireplace($wrong, $correct, $modified);
                    $changes[] = "$wrong → $correct";
                }
            }

            if ($modified !== $content) {
                if (file_put_contents($path, $modified)) {
                    $filesFixed++;
                    $totalChanges += count($changes);
                    $fixedFiles[] = [
                        'file' => basename($path),
                        'path' => $path,
                        'changes' => $changes
                    ];
                }
            }
        }
    }

    echo "<div class='success'><b>Selesai!</b></div>";
    echo "<div class='info'>
            File discan: <b>$filesScanned</b><br>
            File diperbaiki: <b>$filesFixed</b><br>
            Total perubahan: <b>$totalChanges</b>
          </div>";

    foreach ($fixedFiles as $f) {
        echo "<div class='file'>
                <b>{$f['file']}</b><br>
                <small>{$f['path']}</small><br>";
        foreach ($f['changes'] as $c) {
            echo "<div><code>$c</code></div>";
        }
        echo "</div>";
    }

} else {
?>
<div class="error">
<b>⚠️ PENTING</b><br>
Script ini hanya memperbaiki <b>TYPO NAMA TABEL DI FILE PHP</b>.<br>
Jika tabel belum ada di database, kamu tetap harus membuatnya di phpMyAdmin.
</div>

<form method="post">
<button name="fix">🚀 Mulai Perbaikan</button>
</form>

<?php } ?>

</div>
</body>
</html>
