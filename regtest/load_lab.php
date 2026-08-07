<?php
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	if(isset($_GET["par1"])){
		$par1=$_GET["par1"];
		$qry=mysqli_query($connection,"SELECT id, name FROM msappellatelabtable WHERE status=1 AND inexcountry='$par1' ORDER BY name ASC");
		// UI only: emit the SAME styling as the initial field — form-control for consistent
		// height/alignment/dropdown chevron, plus a "Select Laboratory" placeholder so the
		// refreshed field matches the rest of the form. The query/filter logic is unchanged.
		echo("<select name='lab' id='lab' class='form-control' required>");
		echo("<option value=''>Select Laboratory</option>");
		while(list($id,$val)=mysqli_fetch_row($qry)){ echo("<option value='$id'>".htmlspecialchars($val)."</option>");}
		echo("</select>");
	}
?>