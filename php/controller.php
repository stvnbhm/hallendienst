<?php

/*
 * Controller to Hallendienst
 * 
 * (c) M.Klein
 */
session_start();
require("functions.inc.php");
require("qrcode.inc.php");

// Session/Action optional lesen (PHP 8.2+, leere act bei direktem Aufruf)
if (($_SESSION["user"] ?? "") == "") {
//    header("location:../index.php");
}

$action = $_REQUEST["act"] ?? "";

/*
 * register
 * daten aus eingabe mit der mitgliederliste vergleichen
 * wenn mtgl und name und gebdatum zusammenpassen -> eintragen
 * sonst fehler ausgeben
 */
if ($action == "REG") {
    // JSON für register.html (jQuery ajax, dataType: json)
    header("Content-Type: application/json; charset=utf-8");

    $con = mysql_open("hallendienst");
    if (($_REQUEST["mtgl"] ?? "") == "") {
        $_REQUEST["mtgl"] = "GAST";
    }
    // funktion-Spalte: gast vs. mitglied (vorher undefiniert → SQL-Fehler)
    $funktion = ($_REQUEST["mtgl"] == "GAST") ? "gast" : "mitglied";
    $qrcode = uniqid('', true);
    $noerr = true;
    $errInfo = "";

    if ($_REQUEST["mtgl"] != "GAST") {
        // Mitgliedsdaten prüfen (Logik korrigiert: Fehler wenn Datensatz fehlt oder nicht passt)
        $sql = "select * from mitglieder where mtgl='" . $_REQUEST["mtgl"] . "'";
        $rs = mysqli_query($con, $sql);
        $ds = mysqli_fetch_assoc($rs);
        if (!$ds
            || strtoupper($ds["name"]) != strtoupper($_REQUEST["nachname"])
            || $ds["gebdat"] != $_REQUEST["gebdat"]) {
            $noerr = false;
            $errInfo = "Ihre Mitgliedsdaten stimmen nicht!";
        }
    }

    if ($noerr) {
        // Duplikat: bestehenden QR zurückgeben statt erneut einzufügen
        $sql = "select qrcode from registriert where vorname='" . strtoupper($_REQUEST["vorname"]) . "'"
            . " and name='" . strtoupper($_REQUEST["nachname"]) . "'"
            . " and gebdat='" . $_REQUEST["gebdat"] . "'"
            . " and mtgl='" . $_REQUEST["mtgl"] . "'";
        $rs = mysqli_query($con, $sql);
        if ($existing = mysqli_fetch_assoc($rs)) {
            $qrcode = $existing["qrcode"];
            $generator = new QRCode($qrcode, ["w" => 300, "h" => 300]);
            $image = $generator->render_image();
            ob_start();
            imagepng($image);
            $imgdata = ob_get_clean();
            imagedestroy($image);

            echo json_encode([
                "art" => "reg",
                "dat" => date("d.m.Y H:i:s"),
                "code" => $qrcode,
                "qr_url" => "php/qrcode.inc.php?d=" . rawurlencode($qrcode) . "&w=300&h=300",
                "qr" => base64_encode($imgdata),
                "info" => "Registrierung bereits vorhanden – QR-Code erneut angezeigt.",
                "ok" => true,
            ]);
            exit;
        }
    }

    if ($noerr) {
        $sql = "insert into registriert (datum,funktion,vorname,name,gebdat,mtgl,strasse,plz,ort,tel,email,qrcode) values(";
        $sql .= "'" . date("Y-m-d") . "','" . $funktion . "','" . strtoupper($_REQUEST["vorname"]) . "','" . strtoupper($_REQUEST["nachname"]) . "','" . $_REQUEST["gebdat"] . "','" . $_REQUEST["mtgl"] . "','" . $_REQUEST["strasse"] . "'";
        $sql .= ",'" . $_REQUEST["plz"] . "','" . $_REQUEST["ort"] . "','" . $_REQUEST["tel"] . "','" . $_REQUEST["email"] . "','" . $qrcode . "');";
        $rs = mysqli_query($con, $sql);

        if ($rs) {
            // qr_url + base64 qr für register.html; json_encode statt String-JSON
            $generator = new QRCode($qrcode, ["w" => 300, "h" => 300]);
            $image = $generator->render_image();
            ob_start();
            imagepng($image);
            $imgdata = ob_get_clean();
            imagedestroy($image);

            echo json_encode([
                "art" => "reg",
                "dat" => date("d.m.Y H:i:s"),
                "code" => $qrcode,
                "qr_url" => "php/qrcode.inc.php?d=" . rawurlencode($qrcode) . "&w=300&h=300",
                "qr" => base64_encode($imgdata),
                "ok" => true,
            ]);
            exit;
        }
        $errInfo = "Fehler beim Anlegen!";
    }

    echo json_encode([
        "art" => "err",
        "info" => $errInfo ?: "Registrierung fehlgeschlagen!",
        "ok" => true,
    ]);
    exit;
}

/*
 * selfcheckinout 
 * Der qrcode aus der registrierung wird übergeben und in die CHECKIN liste eingetragen
 */
if ($action == "SCH") {
    // Self-Check-in per QR — JSON für js/self-checkin.js
    header("Content-Type: application/json; charset=utf-8");

    $con = mysql_open("hallendienst");
    $qr = $_REQUEST["qr"] ?? "";
    $error = "";
    $sql = "select * from registriert where qrcode='" . $qr . "'";
    $rs = mysqli_query($con, $sql);
    if ($ds = mysqli_fetch_assoc($rs)) {
        if ($ds["mtgl"] == "GAST") {
            $sqlg = "select count(uid) as anz from checkin where registeruid=" . $ds["uid"];
            $rsg = mysqli_query($con, $sqlg);
            if ($dsg = mysqli_fetch_assoc($rsg)) {
                if ($dsg["anz"] > 0) {
                    $error = "Bitte verständige den Hallendienst (Anzahl)";
                }
            }
        } else {
            $sqlm = "select * from mitglieder where mtgl='" . $ds["mtgl"] . "'";
            $rsm = mysqli_query($con, $sqlm);
            if ($dsm = mysqli_fetch_assoc($rsm)) {
                if ($dsm["bezahlt"] != 0) {
                    $error = "offen ";
                }
                if ($dsm["aktiv"] != "aktiv") {
                    $error .= $dsm["aktiv"] . " ";
                }
                if ($error != "") {
                    $error = "Bitte verständige den Hallendienst ( " . trim($error) . ")";
                }
            }
        }
        if ($error == "") {
            // checkout IS NULL (MySQL 8.4); Toggle Check-in / Check-out am selben Tag
            $sql = "select * from checkin where registeruid='" . $ds["uid"] . "' and checkin like '" . date("Y-m-d") . "%' and checkout IS NULL;";
            $rs = mysqli_query($con, $sql);
            if ($rs->num_rows == 0) {
                $sql = "insert into checkin (registeruid,mtgl,checkin) values('" . $ds["uid"] . "','" . $ds["mtgl"] . "',now());";
                $res = mysqli_query($con, $sql);
                if ($res) {
                    echo json_encode([
                        "art" => "ci",
                        "dat" => date("d.m.Y H:i:s"),
                        "ok" => true,
                    ]);
                    exit;
                }
            } else {
                $sql = "update checkin set checkout=now() where registeruid='" . $ds["uid"] . "';";
                $res = mysqli_query($con, $sql);
                if ($res) {
                    echo json_encode([
                        "art" => "co",
                        "dat" => date("d.m.Y H:i:s"),
                        "ok" => true,
                    ]);
                    exit;
                }
            }
            echo json_encode(["ok" => false, "err" => "Check-in konnte nicht gespeichert werden"]);
            exit;
        }
        echo json_encode(["ok" => false, "err" => $error]);
        exit;
    }
    echo json_encode(["ok" => false, "err" => "QR-Code unbekannt"]);
    exit;
}

/*
 * checkinout 
 * Die Mitgliedsnummer und UID aus der registrierung wird übergeben und in die CHECKIN liste eingetragen
 */
if ($action == "CH") {
    header("Content-Type: application/json; charset=utf-8");

    $con = mysql_open("hallendienst");
    $uid = $_REQUEST["uid"] ?? "";
    $mtgl = $_REQUEST["mtgl"] ?? "";
    $info = $_REQUEST["info"] ?? "";
    // prüfen ob schon vorhanden (checkout IS NULL statt Legacy-Datum)
    $sql = "select * from checkin where  registeruid='" . $uid . "' and checkin like '" . date("Y-m-d") . "%' and checkout IS NULL;";
    $rs = mysqli_query($con, $sql);
    if ($rs && $rs->num_rows == 0) {
        $sql = "insert into checkin (registeruid,mtgl,checkin,info) values('" . $uid . "','" . $mtgl . "',now(),'" . $info . "');";
        $res = mysqli_query($con, $sql);
        // format_checkin_info() für Anzeige in dienst.html nach AJAX-Check-in
        $ret = '{"art":"ci","dat":"' . format_checkin_info(date('Y-m-d H:i:s')) . '"';
    } else {
        $sql = "update checkin set checkout=now() where registeruid='" . $uid . "' and checkout IS NULL;";
        $res = mysqli_query($con, $sql);
        $ret = '{"art":"co","dat":""';
    }
    if ($res) {
        echo $ret . ',"ok":true}';
    } else {
        echo '{"ok":false}';
    }
    exit;
}


/*
 * checkin 
 * Alle checkins auschecken
 */
if ($action == "COA") {
    $con = mysql_open("hallendienst");
    // Alle offenen Check-ins schließen (checkout IS NULL)
    $sql = "update checkin set checkout=now() where checkout IS NULL";
    $res = mysqli_query($con, $sql);
    if ($res) {
        echo "true";
    } else {
        echo "false";
    }
}

/*
 * statistik aktualisieren
 * 
 */
if ($action == "stat") {
    $con = mysql_open("hallendienst");
    // Statistik-Endpoint: checkout IS NULL für MySQL 8.4
    $sql="select count(uid) as anz from checkin where checkin like '%".date("Y-m-d")."%' and checkout IS NULL";
    $check = mysql_count($sql);
    // registriert
    $sql="select count(uid) as anz from registriert ";
    $reg = mysql_count($sql);
    // angemeldet gast
    $sql="select count(c.uid) as anz from checkin as c left join registriert as r on r.uid=c.registeruid  where funktion='gast' and c.checkin like '".date("Y-m-d")."%' and c.checkout IS NULL";
    $gast = mysql_count($sql);
    //angemeldet mitgleider
    $mit=$checkin-$gast;
    $ret = '{"ch":'.$check.',"re":' . $reg . ',"ga":' . $gast . '","mi":"' . $mit . '}';
    echo $ret;
}


/*
 * import mitgliederliste
 * 
 * im verwalt.html wird die mitgliederliste als csv datei ausgewählt und hierher importiert.
 * die mitglieder werden zeile für zeile eingelesen und in der mitgliedertabelle gesucht. 
 * ist die mitgliedsnummer vorhanden werden wie daten aktualisiert
 * ist sie neu wird sie angelegt.
 * 
 * 0                    1	2	3	4               5               6               7               8               9	10	11	12	13	14	15	16	17	18	19	20	21	22
 * Mitgliedsnummer	Anrede	Titel	Vorname	Nachname	Titel_nach	Geburtsdatum	Kategorie	Kategoriename	Betrag offen vorletztes Jahr	Betrag offen Vorjahr	Betrag offen	Spende	Strasse	Hausnummer	PLZ	Ort	Staat	Eintrittsdatum	Austrittsdatum	Beitrittsjahre	Email	Status
 */

if ($action == "import") {
    if ($_FILES['csv']['name'] != "") {
        $con = mysql_open("hallendienst");
        $neu = 0;
        $change = 0;
        $f = fopen($_FILES['csv']['tmp_name'], "r");
        while (feof($f) == false) {
            // 5. Parameter für PHP 8.4 (escape character)
            $arr = fgetcsv($f, 1000, ";", '"', "\\");
            if ($arr !== false) {
                if ($arr[0] != "Mitgliedsnummer") {
                    
                    $sqla = "select * from mitglieder where mtgl='" . $arr[0] . "'";
                    $res = mysqli_query($con, $sqla);
                    if ($row = mysqli_fetch_assoc($res)) {
                        $alter = alter($arr[6]);
                        $arr[3]=daCrypt(strtoupper(trim($arr[3])));
                        $arr[4]=daCrypt(strtoupper(trim($arr[4])));
                        $arr[6]=daCrypt(sqldatum($arr[6]));
                        $sql = "update mitglieder set ";
                        $sql .= "name='" . $arr[4] . "',";
                        $sql .= "vorname='" . $arr[3] . "',";
                        $sql .= "gebdat='" . $arr[6] . "',";
                        $sql .= "alt='" . $alter . "',";

                        $sql .= "aktiv='" . $arr[22] . "', ";
                        $sql .= "bezahlt='" . $arr[11] . "' ";
                        $sql .= "where uid=" . $row["uid"];
                        $change++;
                    } else { // neu
                        $alter = alter($arr[6]);
                        $sql = "INSERT INTO mitglieder (mtgl,name,vorname,gebdat,alt,aktiv,bezahlt) ";
                        $sql .= " VALUES ('" . $arr[0] . "','" . $arr[4] . "','" . $arr[3] . "','" . $arr[6] . "','" . $alter . "','" . $arr[22] . "','" . $arr[11] . "')";
                        $neu++;
                    }
                    $res = mysqli_query($con, $sql);
                } // nummer
            }
        }
        fclose($f);
        unlink($_FILES['csv']['tmp_name']);
        echo "File: " . $_FILES['csv']['name'] . " importiert\n" . $neu . " angelegt," . $change . " geändert";
    } else {
        echo "Beim Upload ist ein Fehler aufgetreten!";
    }
}

/*
 * export alle checkins mit registerdaten
 * 
 */

if ($action=="exp") {
    header("Content-Type: application/csv");
    header("Content-Disposition: attachment; filename=auslastung.csv");
    header("Pragma: no-cache");
    header("Expires: 0");
    echo "MTGL;Name;Vorname;GebDat;Strasse;PLZ;Ort;Tel;Email;CheckIN;CheckOUT;Info\n";
    $con = mysql_open("hallendienst");
    $sql="select r.*,checkin,checkout,info from registriert as r left join checkin as c on r.uid=c.registeruid order by trim(name),vorname,checkin; ";
    $rs=mysqli_query($con,$sql);
    while($ds=mysqli_fetch_assoc($rs)) {
        echo utf8_decode($ds["mtgl"].";".$ds["name"].";".$ds["vorname"].";".$ds["gebdat"].";".$ds["strasse"].";".$ds["plz"].";".$ds["ort"].';="'.$ds["tel"].'";'.$ds["email"].";".$ds["checkin"].";".$ds["checkout"].";".$ds["info"])."\n";
    }
}

/*
 * bar: gib alle checkins / monat und jahr zurück
 * 
 */
if ($action == "bar") {
    $ret="";
    $con = mysql_open("hallendienst");
    // order by mon (nicht checkin) — korrekte Monatsreihenfolge im Chart
    $sql="select month(checkin) as mon,count(uid) as anz from checkin where year(checkin)='".date("Y")."' group by month(checkin) order by mon";
    $rs=mysqli_query($con,$sql);
    while($ds=mysqli_fetch_assoc($rs)) {
        if ($ret!="") { $ret.=","; }
        $ret.='"'.$ds["mon"].'":'.$ds["anz"];
    }    
    echo "{".$ret."}";
}