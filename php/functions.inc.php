<?php

/* 
 * Functions to Hallendienst
 * 
 * (c) M.Klein
 */
require("config.inc.php");

/*
 * $_REQUEST
 * 
 * prüfe $_REQUEST["auf mysql_injection
 * 
 */
if (count($_REQUEST)!=0) {
    $con = mysqli_connect(DB_HOST, DB_USERNAME, DB_PASSWORD);
    foreach($_REQUEST as $key=>$data) {
        $_REQUEST[$key]= mysqli_escape_string($con, $data);
    }
}
/*
 * mysql_open
 * 
 * Öffnen der Datenbank und rückgabe der Connection
 * @db_name Name der Datenbank
 * @ret: Connection
 * 
 */
function mysql_open($db_name)
{
    $con = mysqli_connect(DB_HOST, DB_USERNAME, DB_PASSWORD);
    $db_name = mysqli_real_escape_string($con, $db_name);
    mysqli_select_db($con, $db_name);
    mysqli_set_charset($con, "utf8");
    return $con;
}

/*
 * mysql_count
 * 
 * zähle alle datensätze und gib sie als int zurück
 * @sql SQL String
 * @ret: anzahl
 * 
 */

// Offener Check-in: MySQL 8.4 speichert checkout als NULL statt '0000-00-00 00:00:00'
function is_open_checkin($checkout) {
    return $checkout === null || $checkout === '' || $checkout === '0000-00-00 00:00:00';
}

// Anzeige in der Dienst-Liste und AJAX-Antwort nach manuellem Check-in (z. B. „Eingecheckt 14:30 Uhr“)
function format_checkin_info($checkin) {
    if ($checkin === null || $checkin === '') {
        return '';
    }
    $ts = strtotime($checkin);
    if ($ts === false) {
        return '';
    }
    return 'Eingecheckt ' . date('H:i', $ts) . ' Uhr';
}

function mysql_count($sql) {
    global $con;
    $rs = mysqli_query($con,$sql);
    // Bei SQL-Fehler 0 statt Notice/Warning (z. B. nach Schema-Wechsel)
    if (!$rs) {
        return 0;
    }
    $fi = mysqli_fetch_assoc($rs);
    if (empty($fi["anz"])) {
        return(0);
    } else {
        return($fi["anz"]);
    }
}


/*
 * HTMLread
 * 
 * Einlesen der HTML datei in $part
 * @tfile Pfad + Name der htmldatei
 * @ret: Array
 * 
 */
function HTMLread($tfile)
{
    $index = 0;
    $part = array('');
    if (is_file($tfile)) { // wenn vorhanden
        $fi = fopen($tfile, "r");
        while (!feof($fi)) {
            $line = fgets($fi, 4000);
            if ((stristr($line, "{part") !== false)) {
                $index++;
                $part[$index] = "";
            } else {
                $line = str_replace("%7B", "{", $line);
                $line = str_replace("%7D", "}", $line);
                $part[$index] .= str_replace("../", "", $line);
            } // if
        }  // while
        fclose($fi);
    } else {
        $part[0]="<html><body>".$tfile." nicht gefunden</body></html>";
    }
    return($part);
}

function reglist($suche) {
    global $con;
    $filter = "";
    if ($suche != "") {
      $filter = "where name like '%".$suche."%' or mtgl like '%".$suche."%'";  
    }
    $sql = "select * from registriert as r left join checkin as c on r.mtgl=c.mtgl ".$filter." order by name; ";
    $rs = mysqli_query($con,$sql);
    while ($fi = mysqli_fetch_assoc($rs)) {
        if ($fi["mtgl"] != "gast") { // mitgliederdaten anzeigen 
            $sqla = "select * from mitglieder where mtgl='".$fi["mtgl"]."'";
            $new["info"] = "";
            // alter anzeigen
            if ($fi["alter"] < 14) { // kind ist elternteil mit
                $new["info"] .= "minderjährig";
            }
            if ($fi["alter"] >= 14 && $fi["alter"] < 18) { // kind ist elternteil mit
                $new["info"] .= "Jugendlicher";
            }
            // bezahlt anzeigen
            if ($fi["bezahlt"] == "1") {
                $new["bezahlt"] = "green";
            } else {
                $new["bezahlt"] = "red";
            }
            // aktiv anzeigen
            if ($fi["aktiv"] == 1) {
                $new["aktiv"] = "green";
            } else {
                $new["aktiv"] = "red";                
            }
        } else {
            // zähle schnuppertage
            
        }
        $new["name"]=$fi["name"];
        $ret[]=$new;
    }
    return json_encode($ret);
}

// Alter
function alter($gebdat) {
    $heute = new DateTime();
    $geburt = new DateTime($gebdat);
    $alter = $heute->diff($geburt);
    return $alter->y;
}

function sqldatum($d) {
    $d = substr($d, 0, 10);
    list($tag, $monat, $jahr) = explode(".", $d);
    return sprintf("%04d-%02d-%02d", $jahr, $monat, $tag);
}

function daCrypt($txt) {
  // $txt=hash("sha256",$txt);  
  return($txt);
}