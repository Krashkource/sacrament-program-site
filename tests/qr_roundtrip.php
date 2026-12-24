<?php
/**
 * Writes QR code PNGs (versions 1-10, all error-correction levels) so an independent decoder can check them.
 * Run:  php tests/qr_roundtrip.php OUTPUT_FOLDER
 */
require __DIR__ . '/../app/bootstrap.php';
use SPM\Export\QrCode;
$out = $argv[1];
@mkdir($out, 0777, true);
$cases = [];
$samples = ['https://programs.example.org', 'A', '', str_repeat('x', 40),
  'otpauth://totp/Example%20Ward%3Ajane.smith%40example.org?secret=JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP&issuer=Example%20Ward&algorithm=SHA1&digits=6&period=30'];
foreach (['L','M','Q','H'] as $lvl) foreach ([1,10,20,30,50,70,90,110,130,150,170,190,210] as $len) {
  $t = substr(str_repeat('https://programs.example.org/program/2026-12-13?x=ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', 8), 0, $len);
  try { $q = QrCode::encode($t, $lvl); } catch (LengthException) { continue; }
  $f = "$lvl-$len-v{$q->version}.png"; file_put_contents("$out/$f", $q->png(6)); $cases[$f] = $t;
}
foreach ($samples as $i => $t) { $q = QrCode::encode($t, 'M'); $f = "sample-$i-v{$q->version}.png"; file_put_contents("$out/$f", $q->png(6)); $cases[$f] = $t; }
file_put_contents("$out/cases.json", json_encode($cases));
echo count($cases), " codes written\n";
