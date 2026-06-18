<?php
session_start();
require "php/functions.inc.php";

// Session sicher lesen (PHP 8.2+: kein Undefined array key "user", Redirect vor HTML-Ausgabe)
$user = $_SESSION["user"] ?? "";
if ($user === "") {
    header("location:login.php");
    exit;
}

$con = mysql_open("hallendienst");
$err="";
$html=HTMLread("html/dienst.html");

$html[0] = str_replace("{benutzer}", $user, $html[0]);

// statistik erzeugen
// angemeldet — checkout IS NULL statt '0000-00-00' (MySQL 8.4 / strict mode)
$sql="select count(uid) as anz from checkin where checkin like '%".date("Y-m-d")."%' and checkout IS NULL";
$checkin = mysql_count($sql);
// registriert
$sql="select count(uid) as anz from registriert ";
$registriert = mysql_count($sql);
// angemeldet gast
$sql="select count(c.uid) as anz from checkin as c left join registriert as r on r.uid=c.registeruid  where funktion='gast' and c.checkin like '".date("Y-m-d")."%' and c.checkout IS NULL";
$gast = mysql_count($sql);

//angemeldet mitgleider
$mitglied=$checkin-$gast;

$html[0] = str_replace("{registriert}",$registriert,$html[0]);
$html[0] = str_replace("{gast}",$gast,$html[0]);
$html[0] = str_replace("{mitglied}",$mitglied,$html[0]);
$html[0] = str_replace("{checkin}",$checkin,$html[0]);

echo $html[0];

// Tabelle aufbauen
// Subqueries statt JOIN+GROUP BY: genau ein Check-in pro Person, heutiger offener Check-in für Anzeige/Filter
$heute = date("Y-m-d");
$sql = "select r.*,"
     . "(select c.checkin from checkin c where c.registeruid=r.uid and c.checkout IS NULL and c.checkin like '".$heute."%' order by c.checkin desc limit 1) as checkin,"
     . "(select c.checkout from checkin c where c.registeruid=r.uid and c.checkout IS NULL and c.checkin like '".$heute."%' order by c.checkin desc limit 1) as checkout,"
     . "(select count(*) from checkin c2 where c2.registeruid=r.uid) as anz "
     . "from registriert as r order by trim(name),vorname";
$rs = mysqli_query($con,$sql);
while ($fi = mysqli_fetch_assoc($rs)) {
    $btncolor="btn_green";
    $bgcolor="";
    $info = "";
    $statuscol = "";
    if ($fi["mtgl"] != "GAST") { // mitgliederdaten anzeigen 
        $sqla = "select * from mitglieder where mtgl='".$fi["mtgl"]."'";
        $rsa = mysqli_query($con,$sqla);
        if ($fia = mysqli_fetch_assoc($rsa)) {
            // alter anzeigen
            if ($fia["alt"] < 14) { // kind ist elternteil mit
                $info .= "minderjährig";
            }
            if ($fia["alt"] >= 14 && $fia["alt"] < 18) { // kind ist elternteil mit
                $info .= "Jugendlicher";
            }
            // bezahlt anzeigen
            if ($fia["bezahlt"] != 0) {
                $statuscol = "red";
                $info .= " offen";
                $btncolor="btn_orange";
            }
            // aktiv anzeigen
            if ($fia["aktiv"] != "aktiv") {
                $statuscol = "red";
                $btncolor="btn_red";
                $info .= " inaktiv";
            }
        }
        $fi["anz"]="";
    } else {
        $btncolor="btn_green";
        $gast=$fi["anz"];
        if ($gast==0) {
            $btncolor="btn_green";
        }
        if ($gast==1) {
            $btncolor="btn_yellow";
        }
        if ($gast>=2) {
            $btncolor="btn_red";
        }
        $info.="Besuche: ".$fi["anz"]."";
    }
    
    $new["name"]=$fi["name"];
    $temp=$html[1];
    $temp = str_replace("{name}",$fi["name"],$temp);
    $temp = str_replace("{vorname}",$fi["vorname"],$temp);
    $temp = str_replace("{uid}",$fi["uid"],$temp);
    $temp = str_replace("{mtgl}",$fi["mtgl"],$temp);
    $temp = str_replace("{info}",$info,$temp);
    // data-eingecheckt-heute für JS-Standardfilter (nur heute Eingecheckte ohne Suche)
    $eingecheckt_heute = (
        $fi["checkin"] != ""
        && is_open_checkin($fi["checkout"])
        && str_starts_with($fi["checkin"], $heute)
    ) ? 1 : 0;
    $temp = str_replace("{eingecheckt_heute}", $eingecheckt_heute, $temp);
    if ($fi["checkin"]!="" && is_open_checkin($fi["checkout"])) {
        // format_checkin_info(): lesbare Uhrzeit statt DB-Timestamp in der Liste
        $temp = str_replace("{checkin-info}", format_checkin_info($fi["checkin"]), $temp);
        $temp = str_replace("{button}","Check-out",$temp);
        $temp = str_replace("{row_checked_in}","is-checked-in",$temp);
        $btncolor="btn_blue"; /* checkout */
    } else {
        $temp = str_replace("{checkin-info}","",$temp);
        $temp = str_replace("{button}","Check-in",$temp);
        $temp = str_replace("{row_checked_in}","",$temp);
    }
    $temp = str_replace("{checkincolor}",$btncolor,$temp);
    $temp = str_replace("{bgcolor}",$bgcolor,$temp);
    echo $temp;
}


echo $html[2];
