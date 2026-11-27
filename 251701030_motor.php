<?php
 declare(strict_types=1);

function adim(array $s, string $a): array {
 if ($s['bitti']) {
 return $s;
 }

 if ($a === 'M') {
 if ($s['gunluk_musteri'] >= 5) {
 return $s;
 }

 $s['musteri_sira']++;
 $s['gunluk_musteri']++;

 $musteri = musteri((int)$s['no'], (int)$s['musteri_sira']);
 $urunKodu = $musteri['urun'];
 $urunAdi = $s['urunler'][$urunKodu]['ad'];

 if ($s['elektrik'] > 0) {
 $s['elektrik']--;
 $s['memnuniyet'] = max(0, $s['memnuniyet'] - 8);
 $s['seri'] = 0;
 $s['gunluk_ret']++;
 $s['log'][] = "👤 {$musteri['ad']} ({$musteri['tip']}, bütçe {$musteri['butce']} TL) {$urunAdi} istiyor → Satış yok";
 } else {
 $istenenAdet = $s['yogunluk'] ? 2 : 1;
 $s['yogunluk'] = false;

 if ($s['urunler'][$urunKodu]['stok'] <= 0) {
 $s['memnuniyet'] = max(0, $s['memnuniyet'] - 4);
 $s['seri'] = 0;
 $s['gunluk_ret']++;
 $s['log'][] = "👤 {$musteri['ad']} ({$musteri['tip']}, bütçe {$musteri['butce']} TL) {$urunAdi} istiyor → Satış yok";
 } else {
 $adet = min($istenenAdet, $s['urunler'][$urunKodu]['stok']);
 $toplamTutar = $s['urunler'][$urunKodu]['fiyat'] * $adet;

 if ($musteri['tip'] === 'Öğrenci' || $musteri['tip'] === 'Burslu Öğrenci') {
 $toplamTutar = intdiv($toplamTutar * 95, 100);
 }

 if ($musteri['butce'] < $toplamTutar) {
 $s['memnuniyet'] = max(0, $s['memnuniyet'] - 2);
 $s['seri'] = 0;
 $s['gunluk_ret']++;
 $s['ret_sayac'][$urunKodu]++;

 if ($s['ret_sayac'][$urunKodu] >= 2) {
 $s['urunler'][$urunKodu]['fiyat'] -= intdiv($s['urunler'][$urunKodu]['fiyat'], 10);
 $s['ret_sayac'][$urunKodu] = 0;
 }

 $s['log'][] = "👤 {$musteri['ad']} ({$musteri['tip']}, bütçe {$musteri['butce']} TL) {$urunAdi} istiyor → Satış yok";
 } else {
 $s['urunler'][$urunKodu]['stok'] -= $adet;
 $s['kasa'] += $toplamTutar;
 $s['memnuniyet'] = min(100, $s['memnuniyet'] + 1);
 $s['ret_sayac'][$urunKodu] = 0;
 $s['seri']++;

 if ($s['seri'] >= 3) {
 $s['kasa'] += 10;
 $s['seri'] = 0;
 }

 if ($s['urunler'][$urunKodu]['stok'] <= 3 && !$s['zam'][$urunKodu]) {
 $s['urunler'][$urunKodu]['fiyat'] += 5;
 $s['zam'][$urunKodu] = true;
 }

 $s['log'][] = "👤 {$musteri['ad']} ({$musteri['tip']}, bütçe {$musteri['butce']} TL) {$urunAdi} istiyor → Satış: {$adet} adet";
 }
 }
 }

 $olayTipi = olay((int)$s['no'], (int)$s['musteri_sira']);
 if ($olayTipi === 'elektrik') {
 $s['elektrik'] = 2;
 $s['log'][] = '⚡ Elektrik kesintisi';
 } elseif ($olayTipi === 'yogunluk') {
 $s['yogunluk'] = true;
 $s['log'][] = '👥 Öğle yoğunluğu';
 } elseif ($olayTipi === 'tedarik') {
 $hedefUrun = null;
 $enFazlaStok = -1;
 foreach ($s['urunler'] as $anahtar => $veri) {
 if ($veri['stok'] > $enFazlaStok) {
 $enFazlaStok = $veri['stok'];
 $hedefUrun = $anahtar;
 }
 }
 if ($hedefUrun !== null) {
 $s['urunler'][$hedefUrun]['stok'] = max(0, $s['urunler'][$hedefUrun]['stok'] - 2);
 }
 $s['log'][] = '📦 Tedarik sorunu';
 } elseif ($olayTipi === 'bahsis') {
 $s['kasa'] += ($s['memnuniyet'] >= 80) ? 20 : 5;
 $s['log'][] = '😊 Memnun müşteri';
 }

 if ($s['memnuniyet'] <= 0) {
 $s['bitti'] = true;
 $s['kazandi'] = false;
 }

 return $s;
 }

 if ($a === 'G') {
 if ($s['gunluk_musteri'] < 5) {
 return $s;
 }

 $kapananGun = $s['gun'];
 $s['kasa'] -= 50 + 10 * $kapananGun;

 if ($s['gunluk_ret'] === 0) {
 $s['memnuniyet'] = min(100, $s['memnuniyet'] + 3);
 } elseif ($s['gunluk_ret'] >= 2) {
 $s['memnuniyet'] = max(0, $s['memnuniyet'] - 5);
 }

 $s['urunler']['tost']['stok'] -= intdiv($s['urunler']['tost']['stok'], 2);
 $s['urunler']['hamburger']['stok'] -= intdiv($s['urunler']['hamburger']['stok'], 2);

 $s['gunluk_musteri'] = 0;
 $s['gunluk_ret'] = 0;
 $s['seri'] = 0;
 $s['elektrik'] = 0;
 $s['yogunluk'] = false;
 $s['log'][] = "🌙 Gün {$kapananGun} kapandı";

 if ($s['kasa'] < 0 || $s['memnuniyet'] <= 0) {
 $s['bitti'] = true;
 $s['kazandi'] = false;
 } elseif ($s['gun'] >= 5) {
 $s['bitti'] = true;
 $s['kazandi'] = ($s['kasa'] >= 1000 && $s['memnuniyet'] >= 60);
 } else {
 $s['gun']++;
 }

 return $s;
 }

 if (preg_match('/^T-([a-z]+)-(\d+)$/', $a, $m) === 1) {
 $urunKodu = $m[1];
 $istenenAdet = (int)$m[2];

 if (!isset($s['urunler'][$urunKodu]) || $istenenAdet <= 0) {
 return $s;
 }

 $birimFiyat = $s['urunler'][$urunKodu]['fiyat'] * 2;
 if ($istenenAdet >= 5) {
 $birimFiyat = intdiv($birimFiyat * 80, 100);
 }

 $alinanAdet = $birimFiyat > 0 ? min($istenenAdet, max(0, intdiv($s['kasa'], $birimFiyat))) : 0;
 $s['urunler'][$urunKodu]['stok'] += $alinanAdet;
 $s['kasa'] -= $alinanAdet * $birimFiyat;
 $s['log'][] = "🚚 {$s['urunler'][$urunKodu]['ad']} tedarik: {$alinanAdet} adet";

 return $s;
 }

 return $s;
 }