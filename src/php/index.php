<?php
include_once "./wrapper/IRequest.php";
include_once "./wrapper/RuntimeData.php";
include_once "./wrapper/SimpleTools.php";

include_once "./lib/controller/HelldeskController.php";
include_once "./lib/helldesk/HelldeskDatabaseHandler.php";
include_once "./lib/helldesk/Ticket.php";

include_once "./lib/helldesk/config.php";

use OCP\IRequest;
use OCA\LehrerZimmerOnline\RuntimeData;
use OCA\LehrerZimmerOnline\Controller\HelldeskController;

$runtimeData=new RuntimeData();
$connection = new PDO( 'mysql:dbname=helldesk_database;host=localhost;', 'dbuser', 'meinDBPasswort+2022' );

/** zum Testen ein Ticket erstellen
$_REQUEST= [
'cmd' => "create_ticket",
'title' => "4 Schulaufgaben fertig korrigieren",
'room' => "-",
'description' => "4 Schulaufgaben sind noch fertig zu korrigieren",
'created_by' => "hel",
'assigned_to' => "hel",
'category_id' =>1,
'status_id' => 1,
'priority_id' => 1,
'created_at' => "2026-11-10"
];
*/
if (!isset($_REQUEST['cmd'])) {
    echo file_get_contents("helldesk.html");
    die();
}


$request=new IRequest($_REQUEST);


$runtimeData->set("DB",$connection);
$UserId="hel";
$runtimeData->set("request",$request);
$runtimeData->set("userid",$UserId);


$controller=new HelldeskController($request,$runtimeData);
$result=$controller->handleRequest();
if (!isset($_REQUEST['cli']))
    print(json_encode($result));
else $_REQUEST['result']=$result;

