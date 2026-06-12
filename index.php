<?php
session_start();
require "php/functions.inc.php";

$html=HTMLread("html/index.html");

echo $html[0];
