<?php
	$host="localhost";
	$database="commondb";
	$user="root";
	$password="";
		 
	$commondb=mysqli_connect($host, $user, $password, $database);
	if($commondb === false){die("ERROR: Could not connect. " . mysqli_connect_error());}
	
	$db_host="localhost";
	$db_user="root";
	$db_password="";
	$db_name="ndtlisdb";

	#	$db_user="mpqmsusr";
	#   $db_password="NPR)t6k<{n";
	
	$connection=mysqli_connect($db_host, $db_user, $db_password,$db_name);
	if($connection === false){die("ERROR: Could not connect. " . mysqli_connect_error());}

?>