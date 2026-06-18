<?php
session_start();
require "php/functions.inc.php";

$err="";
$html=HTMLread("html/login.html");

// Request-Parameter mit Default (PHP 8.2+: kein Undefined array key bei Erstaufruf ohne POST)
$loginName = $_REQUEST["name"] ?? "";
$loginPassword = $_REQUEST["password"] ?? "";

if ($loginName != "") {
    $err="";
    $con=mysql_open("hallendienst");
    $sql="select * from benutzer where name='".$loginName."'";
    $rs=mysqli_query($con,$sql);
    if ($fi=mysqli_fetch_assoc($rs)) {
//        if ($fi["passwort"]==password_hash($loginPassword, PASSWORD_BCRYPT, ["cost" => 13])) {
        if ($fi["passwort"] == $loginPassword) {
            $_SESSION["user"]=$fi["name"]; // username 
            if ($fi["function"]=="ADMIN") {
                header("location:verwalt.php");
            } else {
                header("location:dienst.php");
            }
        }
    }
    $err="Anmeldung nocht möglich!";
    $html[0]=str_replace("{display}","",$html[0]);
}

$html[0]=str_replace("{error}",$err,$html[0]);
$html[0]=str_replace("{display}","display-none",$html[0]);

echo $html[0];

