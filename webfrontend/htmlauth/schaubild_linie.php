<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
if (!function_exists('gardena_config')) {
    $ga_sb = basename(dirname(__DIR__)) === 'plugins' ? dirname(__DIR__, 4) . '/bin/plugins/' . basename(__DIR__) : dirname(__DIR__, 2) . '/bin';
    require_once $ga_sb . '/header.inc.php';
}
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('gardena_schaubild')) {

function gardena_schaubild_ordner()
{
    return dirname(gardena_konfigdatei());
}

/** Name des Geraets im Thema: wie gardena_befehle_tabelle(), bei Gleichnamigen und Ueberlangen die Kennung. */
function gardena_schaubild_teile(array $geraete)
{
    $zahl = array_count_values(array_map(function ($g) { return gardena_befehl_teil($g[1]); }, $geraete));
    $aus = array();
    foreach ($geraete as $g) {
        $t = gardena_befehl_teil($g[1]);
        $aus[$g[0]] = $t === '' || $zahl[$t] > 1 || strlen($t) > 40 ? gardena_befehl_teil($g[0]) : $t;
    }
    return $aus;
}

function gardena_schaubild()
{
    $L = gardena_schaubild_linie();
    $c = gardena_config();
    $ordner = gardena_schaubild_ordner();
    $cache = json_decode((string) @file_get_contents($ordner . '/devices_cache.json'), true);
    $geraete = gardena_abbild_geraete($cache);
    $teile = gardena_schaubild_teile($geraete);
    $quellen = gardena_ansage_quelle_lesen();
    $status = gardena_status_lesen($ordner);
    $jetzt = time();
    $karten = array();
    $regler = array();
    $feuchte = array();
    foreach ($geraete as $g) {
        list($id, $name, $dev) = $g;
        $s = isset($dev['services']) && is_array($dev['services']) ? $dev['services'] : array();
        $w = function ($dienst, $attr) use ($s) {
            $v = isset($s[$dienst][$attr]['value']) ? $s[$dienst][$attr]['value'] : null;
            return is_scalar($v) && !gardena_wert_fehlt($v) ? $v : null;
        };
        $k = array('name' => $name, 'text' => '', 'lage' => 'aus', 'werte' => array(), 'regler' => array());
        $online = gardena_zahlen_ableiten('COMMON', isset($s['COMMON']) ? $s['COMMON'] : array());
        $r = array();
        foreach (array('MOWER', 'VALVE', 'POWER_SOCKET') as $dienst) {
            if (!isset($s[$dienst]) || !is_array($s[$dienst])) { continue; }
            $z = gardena_zahlen_ableiten($dienst, $s[$dienst]);
            $an = $dienst === 'MOWER' ? 'maeht' : ($dienst === 'VALVE' ? 'offen' : 'an');
            $ist = isset($z[$an]) ? $z[$an] : null;
            $wort = !empty($z['stoerung']) ? 'STOERUNG' : ($ist === null ? 'UNBEKANNT' : ($dienst === 'MOWER' && !empty($z['station']) ? 'STATION' : $dienst . '_' . ($ist ? '1' : '0')));
            $k['text'] = gardena_t('BILD.Z_' . $wort);
            $k['lage'] = $wort === 'STOERUNG' ? 'fehler' : ($ist === null ? 'weg' : ($ist ? 'an' : 'aus'));
            $q = isset($quellen[(string) $w($dienst, '_service_id')]) ? $quellen[(string) $w($dienst, '_service_id')] : null;
            if ($dienst === 'VALVE' && $ist && $q !== null && $q['sek'] > 0 && $q['t'] + $q['sek'] > $jetzt) {
                $rest = $q['t'] + $q['sek'] - $jetzt;
                $k['anteil'] = 100 * $rest / $q['sek'];
                $k['anteil_text'] = sprintf(gardena_t('BILD.REST'), schaubild_dauer($rest, $L));
            }
            if ($dienst === 'MOWER' && is_numeric($w('MOWER', 'operatingHours'))) {
                $k['werte'][] = array(gardena_t('BILD.STUNDEN'), schaubild_mit((float) $w('MOWER', 'operatingHours'), array('einheit' => 'h'), $L));
                if ((int) $c['MESSER_INTERVALL'] > 0) {
                    $rest = (int) $c['MESSER_INTERVALL'] - ((float) $w('MOWER', 'operatingHours') - (int) $c['MESSER_BASIS']);
                    $k['werte'][] = array(gardena_t('BILD.MESSER'), $rest > 0 ? schaubild_mit($rest, array('einheit' => 'h'), $L) : gardena_t('BILD.FAELLIG'));
                }
            }
            $mehr = isset($dev['mehrfach'][$dienst]) && (int) $dev['mehrfach'][$dienst] > 1;
            foreach ($dienst === 'MOWER' ? array('betrieb', 'maehen') : ($dienst === 'VALVE' ? ($ist ? array('stoppen') : array('bewaessern')) : ($ist ? array('schalten') : array('einschalten'))) as $b) {
                $x = array('id' => $b . '_' . $teile[$id], 'name' => gardena_t('BILD.R_' . strtoupper($b)), 'befehl' => '{geraet}/' . $b, 'teile' => array('geraet' => $teile[$id]), 'rueckmeldung' => false,
                    'gefahr' => true, 'frage' => sprintf(gardena_t('BILD.F_BEFEHL'), $name));
                if (in_array($b, array('maehen', 'bewaessern', 'einschalten'), true)) { $x += array('einheit' => 'min', 'anfang' => $b === 'bewaessern' ? 30 : 60, 'max' => $b === 'bewaessern' ? 180 : 480, 'schritt' => 5, 'min' => 5); }
                if ($b === 'betrieb') { $x['werte'] = array('zeitplan' => gardena_t('BILD.W_ZEITPLAN'), 'parken' => gardena_t('BILD.W_PARKEN'), 'parken_dauerhaft' => gardena_t('BILD.W_DAUERHAFT')); }
                if ($b === 'schalten') { $x['werte'] = array('aus' => gardena_t('BILD.W_AUS')); }
                if ($b === 'stoppen' && (string) $c['TOKEN'] !== '') {
                    $x['http'] = 'http://' . gardena_schaubild_host() . '/plugins/' . basename($ordner) . '/index.php?action=command&type=VALVE_CONTROL&cmd=STOP_UNTIL_NEXT_TASK&device=' . rawurlencode($name) . '&token=' . rawurlencode((string) $c['TOKEN']);
                }
                if ($mehr) { $x['sperre'] = gardena_t('BILD.G_MEHRFACH'); }
                $r[] = $x;
            }
        }
        if (isset($online['online']) && $online['online'] === 0) { $k['lage'] = 'weg'; $k['werte'][] = array(gardena_t('BILD.FUNK'), gardena_t('BILD.OFFLINE')); }
        if (is_numeric($w('COMMON', 'batteryLevel'))) { $k['werte'][] = array(gardena_t('BILD.BATTERIE'), schaubild_mit((float) $w('COMMON', 'batteryLevel'), array('einheit' => '%'), $L)); if ($k['lage'] === 'aus' && (float) $w('COMMON', 'batteryLevel') < 20) { $k['lage'] = 'warn'; } }
        foreach (array('soilTemperature' => 'BODEN', 'ambientTemperature' => 'LUFT') as $a => $t) {
            if (is_numeric($w('SENSOR', $a))) { $k['werte'][] = array(gardena_t('BILD.' . $t), schaubild_mit((float) $w('SENSOR', $a), array('einheit' => '°C'), $L)); }
        }
        if (is_numeric($w('SENSOR', 'soilHumidity'))) { $feuchte[] = array('name' => $name, 'wert' => (float) $w('SENSOR', 'soilHumidity'), 'einheit' => '%', 'min' => 0, 'max' => 100, 'art' => 'plan'); }
        if (count($regler) + count($r) <= 12) {
            foreach ($r as $x) { $regler[] = $x; $k['regler'][] = $x['id']; }
        }
        $karten[] = $k;
    }
    $bilder = array(array('art' => 'karten', 'id' => 'geraete', 'titel' => gardena_t('BILD.T_GERAETE'), 'karten' => $karten, 'leer' => gardena_t('BILD.LEER')));
    if ($feuchte) { $bilder[] = array('art' => 'ring', 'id' => 'feuchte', 'titel' => gardena_t('BILD.T_FEUCHTE'), 'ringe' => $feuchte); }
    $regler[] = array('id' => 'abruf', 'name' => gardena_t('BILD.R_ABRUF'), 'befehl' => 'abruf', 'rueckmeldung' => false, 'hilfe' => gardena_t('BILD.H_ABRUF'))
        + ((string) $c['TOKEN'] !== '' ? array('http' => 'http://' . gardena_schaubild_host() . '/plugins/' . basename($ordner) . '/index.php?action=refresh&token=' . rawurlencode((string) $c['TOKEN'])) : array());
    return array('stand' => (int) $status['letzter_erfolg'] > 0 ? (int) $status['letzter_erfolg'] : null, 'alt_ab' => 180 * gardena_intervall($c), 'teile' => $bilder, 'regler' => $regler);
}

function gardena_schaubild_host()
{
    return isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '' ? preg_replace('/[^A-Za-z0-9\.\-:]/', '', (string) $_SERVER['HTTP_HOST']) : (gethostname() ?: 'loxberry');
}

function gardena_schaubild_senden($b, $w, array $t)
{
    if ($b === 'abruf') { $r = gardena_abruf_starten('http'); }
    else {
        $dienst = array('maehen' => 'MOWER', 'betrieb' => 'MOWER', 'bewaessern' => 'VALVE', 'stoppen' => 'VALVE', 'zeitplan' => 'VALVE', 'einschalten' => 'POWER_SOCKET', 'schalten' => 'POWER_SOCKET');
        $fest = array('betrieb/zeitplan' => 'START_DONT_OVERRIDE', 'betrieb/parken' => 'PARK_UNTIL_NEXT_TASK', 'betrieb/parken_dauerhaft' => 'PARK_UNTIL_FURTHER_NOTICE', 'stoppen/1' => 'STOP_UNTIL_NEXT_TASK',
            'zeitplan/aussetzen' => 'PAUSE', 'zeitplan/fortsetzen' => 'UNPAUSE', 'schalten/dauerhaft' => 'START_OVERRIDE', 'schalten/aus' => 'STOP_UNTIL_NEXT_TASK');
        $dauer = in_array($b, array('maehen', 'bewaessern', 'einschalten'), true);
        if (!isset($dienst[$b]) || (!$dauer && !isset($fest[$b . '/' . $w]))) { return array(false, gardena_t('BILD.G_WERT')); }
        list($id, $grund) = gardena_befehl_geraet(isset($t['geraet']) ? $t['geraet'] : '');
        if ($id === '') { return array(false, $grund); }
        $r = gardena_befehl_ausfuehren($dienst[$b] . '_CONTROL', $dauer ? 'START_SECONDS_TO_OVERRIDE' : $fest[$b . '/' . $w], $id, $dauer ? (string) ((int) $w * 60) : '', 'http');
        gardena_log((int) $r[0] === 200 ? 'INF' : 'ERR', 'Befehl aus dem Schaubild: ' . $r[2]);
    }
    return array((int) $r[0] === 200, (int) $r[0] === 200 ? '' : trim(preg_replace('/^FEHLER: /', '', (string) $r[1])));
}

function gardena_schaubild_linie()
{
    static $L = null;
    if ($L !== null) { return $L; }
    $L = array(
        't' => 'gardena_t',
        'titel' => 'GARDENA smart system',
        'bild' => 'gardena_schaubild',
        'cfg' => function () {
            $c = gardena_config();
            return array('schaubild' => array('takt' => (int) $c['schaubild_takt'], 'steuern' => (int) $c['schaubild_steuern']));
        },
        'speichern' => function ($b) {
            return gardena_cfg_write(gardena_konfigdatei(), array('schaubild_takt' => (string) (int) $b['takt'], 'schaubild_steuern' => (string) (int) $b['steuern'])) ? true : gardena_t('BILD.F_SPEICHERN');
        },
        'sperre' => function ($befehl, $wert) {
            $c = gardena_config();
            if ((string) $c['CLIENT_ID'] === '' || (string) $c['CLIENT_SECRET'] === '') { return gardena_t('BILD.G_ZUGANG'); }
            if ((string) $c['ENABLED'] !== '1') { return gardena_t('BILD.G_AUS'); }
            $bis = strpos($befehl, 'stoppen') !== false || strpos((string) $wert, 'parken') === 0 || $wert === 'aus' ? 0 : gardena_sperre_bis(gardena_schaubild_ordner());
            return $bis > 0 ? sprintf(gardena_t('BILD.G_KONTINGENT'), date('H:i', $bis)) : '';
        },
        'befehle' => function () {
            $f = dirname((string) (new ReflectionFunction('gardena_config'))->getFileName()) . '/befehle_zuordnung.php';
            if (!is_file($f)) { return array(); }
            $z = require $f;
            foreach ($z['befehle'] as $b => $x) {
                $z['befehle'][$b]['tun'] = function ($w, $t) use ($b) { return gardena_schaubild_senden(basename($b), (string) $w, $t); };
            }
            return $z;
        },
    );
    return $L;
}

}
return gardena_schaubild_linie();
