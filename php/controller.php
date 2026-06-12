<?php

/*
 * Controller to Hallendienst
 * 
 * (c) M.Klein
 */
session_start();
require("functions.inc.php");
require("qrcode.inc.php");

if ($_SESSION["user"]=="") {
//    header("location:../index.php");
}

$action = $_REQUEST["act"];

/*
 * register
 * daten aus eingabe mit der mitgliederliste vergleichen
 * wenn mtgl und name und gebdatum zusammenpassen -> eintragen
 * sonst fehler ausgeben
 */
if ($action == "REG") {
    $con = mysql_open("hallendienst");
    if ($_REQUEST["mtgl"] == "") {
        $_REQUEST["mtgl"] = "GAST";
    }
    $qrcode=uniqid('',true);
    $noerr = true;
    if ($_REQUEST["mtgl"]!="GAST") {
        $sql = "select * from mitglieder where mtgl='" . $_REQUEST["mtgl"] . "' and name='" . daCrypt($_REQUEST["nachname"]) . "' and gebdat='" . daCrypt($_REQUEST["gebdat"]) . "'";
        $rs = mysqli_query($con, $sql);
        if ($ds = mysqli_fetch_assoc($rs)) {
            if ((strtoupper($ds["name"]) == daCrypt(strtoupper($_REQUEST["nachname"]))) && ($ds["gebdat"] == daCrypt($_REQUEST["gebdat"])) && ($ds["mtgl"] == $_REQUEST["mtgl"])) {
                $noerr = true;
            } else {
                $noerr=false;
                $ret = '{"art":"err"."info":"Ihre Mitgliedsdaten stimmen nicht!"';
            }
        } else {
            $noerr=false;
            $ret = '{"art":"err"."info":"Ihre Mitgliedsdaten stimmen nicht!"';
        }
    }
    if ($noerr) { // anlegen
        // prüfen ob vorhanden
        $sql = "select * from registriert where  vorname='" . $_REQUEST["vorname"] . "' and  name='" . $_REQUEST["nachname"] . "' and gebdat='" . $_REQUEST["gebdat"] . "'";
        $rs = mysqli_query($con, $sql);
        if ($ds = mysqli_fetch_assoc($rs)) {
            if (($ds["name"] == strtoupper($_REQUEST["nachname"])) && ($ds["gebdat"] == $_REQUEST["gebdat"]) && ($ds["mtgl"] == $_REQUEST["mtgl"])) {
                $noerr = true;
            } else {
                $noerr=false;
                $ret = '{"art":"err"."info":"Ihre Mitgliedsdaten stimmen nicht!"';
            }
        } else {
            $noerr=false;
            $ret = '{"art":"err"."info":"Ihre Mitgliedsdaten stimmen nicht!"';
        }
        $sql = "insert into registriert (datum,funktion,vorname,name,gebdat,mtgl,strasse,plz,ort,tel,email,qrcode) values(";
        $sql .= "'" . date("Y-m-d") . "','" . $funktion . "','" . strtoupper($_REQUEST["vorname"]) . "','" . strtoupper($_REQUEST["nachname"]) . "','" . $_REQUEST["gebdat"] . "','" . $_REQUEST["mtgl"] . "','" . $_REQUEST["strasse"] . "'";
        $sql .= ",'" . $_REQUEST["plz"] . "','" . $_REQUEST["ort"] . "','" . $_REQUEST["tel"] . "','" . $_REQUEST["email"] . "','" . $qrcode . "');";
        $rs = mysqli_query($con, $sql);
        $generator = new QRCode($qrcode, "w=300&h=300");
        $image = $generator->render_image();
        ob_start();
        imagepng($image);
        $imgdata = ob_get_clean();
        imagedestroy($image);

        if ($rs) {
            $ret = '{"art":"reg","dat":"' . date("d.m.Y H:s:i") . '","qr":"'.base64_encode($imgdata).'"';
        } else {
            $ret = '{"art":"err"."info":"Fehler beim Anlegen!"';
        }
    } else {
        $ret = '{"art":"err"';
    }
    echo $ret . ',"ok":true}';
}

/*
 * selfcheckinout 
 * Der qrcode aus der registrierung wird übergeben und in die CHECKIN liste eingetragen
 */
if ($action == "SCH") {
    $con = mysql_open("hallendienst");
    $qr = $_REQUEST["qr"];
    // prüfen ob schon vorhanden
    $error="";
    $sql = "select * from registriert where qrcode='" . $qr . "'";
    $rs = mysqli_query($con, $sql);
    if ($ds = mysqli_fetch_assoc($rs)) {
        if ($ds["mtgl"]=="GAST") {
            // zähle checkins
            $sqlg="select count(uid) as anz from checkin where registeruid=".$ds["uid"];
            $rsg = mysqli_query($con, $sqlg);
            if ($dsg = mysqli_fetch_assoc($rsg)) {
                if ($dsg["anz"]>0) {
                    $error="Bitte verständige den Hallendienst (Anzahl)";
                }
            }
        } else { 
            // mitglied
            $sqlm="select * from mitglieder where mtgl='".$ds["mtgl"]."'";
            $rsm = mysqli_query($con, $sqlm);
            if ($dsm = mysqli_fetch_assoc($rsm)) {
                if ($dsm["bezahlt"]!=0) {
                    $error="offen ";
                }
                if ($dsm["aktiv"]!="aktiv") {
                    $error .= $dsm["aktiv"]." ";
                }
                if ($error!="") {
                    $error="Bitte verständige den Hallendienst ( ".$error.")";
                }
            }
        }
        if ($error=="") { // kein fehler eintragen
            $sql = "select * from checkin where  registeruid='" . $ds["uid"] . "' and checkin like '" . date("Y-m-d") . "%' and checkout='0000-00-00 00:00:00';";
            $rs = mysqli_query($con, $sql);
            if ($rs->num_rows == 0) {
                $sql = "insert into checkin (registeruid,mtgl,checkin) values('" . $ds["uid"] . "','" . $ds["mtgl"] . "',now());";
                $res = mysqli_query($con, $sql);
                $ret = '{"art":"ci","dat":"' . date("d.m.Y H:s:i") . '"';
            } else {
                $sql = "update checkin set checkout=now() where registeruid='" . $ds["uid"] . "';";
                $res = mysqli_query($con, $sql);
                $ret = '{"art":"co","dat":"' . date("d.m.Y H:s:i") . '"';
            }
            if ($res) {
                echo $ret . ',"ok":true}';
            } else {
                echo "{'ok':false}";
            }
        } else {
            echo '{"ok":false,"err":"'.$error.'"}';
        }
    } else {
            echo '{"ok":false}';
    }
}

/*
 * checkinout 
 * Die Mitgliedsnummer und UID aus der registrierung wird übergeben und in die CHECKIN liste eingetragen
 */
if ($action == "CH") {
    $con = mysql_open("hallendienst");
    $uid = $_REQUEST["uid"];
    $mtgl = $_REQUEST["mtgl"];
    $info=$_REQUEST["info"];
    // prüfen ob schon vorhanden
    $sql = "select * from checkin where  registeruid='" . $uid . "' and checkin like '" . date("Y-m-d") . "%' and checkout='0000-00-00 00:00:00';";
    $rs = mysqli_query($con, $sql);
    if ($rs->num_rows == 0) {
        $sql = "insert into checkin (registeruid,mtgl,checkin,info) values('" . $uid . "','" . $mtgl . "',now(),'" . $mtgl . "');";
        $res = mysqli_query($con, $sql);
        $ret = '{"art":"ci","dat":"' . date("d.m.Y H:s:i") . '"';
    } else {
        $sql = "update checkin set checkout=now() where registeruid='" . $uid . "';";
        $res = mysqli_query($con, $sql);
        $ret = '{"art":"co","dat":"' . date("d.m.Y H:s:i") . '"';
    }
    if ($res) {
        echo $ret . ',"ok":true}';
    } else {
        echo '{"ok":false}';
    }
}


/*
 * checkin 
 * Alle checkins auschecken
 */
if ($action == "COA") {
    $con = mysql_open("hallendienst");
    $sql = "update checkin set checkout=now() where checkout='0000-00-00 00:00:00'";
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
    $sql="select count(uid) as anz from checkin where checkin like '%".date("Y-m-d")."%' and checkout='0000-00-00 00:00:00'";
    $check = mysql_count($sql);
    // registriert
    $sql="select count(uid) as anz from registriert ";
    $reg = mysql_count($sql);
    // angemeldet gast
    $sql="select count(c.uid) as anz from checkin as c left join registriert as r on r.uid=c.registeruid  where funktion='gast' and c.checkin like '".date("Y-m-d")."%' and c.checkout='0000-00-00 00:00:00'";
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
            $arr = fgetcsv($f, 1000, ";", '"');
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
    $sql="select month(checkin) as mon,count(uid) as anz from checkin where year(checkin)='".date("Y")."' group by month(checkin) order by checkin";
    $rs=mysqli_query($con,$sql);
    while($ds=mysqli_fetch_assoc($rs)) {
        if ($ret!="") { $ret.=","; }
        $ret.='"'.$ds["mon"].'":'.$ds["anz"];
    }    
    echo "{".$ret."}";
}