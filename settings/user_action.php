<?php
/*
 * MPQMS Admin — User Management backend (Administrator / acl==1 only).
 *
 * SCOPE & SAFETY: commondb.login_table and user_profile_table are SHARED by every portal
 * system, so this module never deletes them. It only manages the per-system MPQMS access
 * row (user_system_access_table, system_id=9) and can reset the (portal-wide) password.
 * "Revoke" removes MPQMS access only — the portal account stays intact. Every change is
 * written to ndtlisdb.mpqms_user_audit. Guards: Administrator-only, CSRF, self-lockout and
 * last-administrator protection, and password reset is limited to existing MPQMS users.
 */
	include_once("../config/auth_ndtlis.php");
	include_once("../config/db_config.php");
	include_once("../config/mpq_validate.php");
	header('Content-Type: application/json');

	mpq_require_role(array(1), true);   // Administrator only
	mpq_csrf_check(true);

	$action = $_POST['action']   ?? '';
	$uname  = trim($_POST['username'] ?? '');
	$me     = $_SESSION['users'] ?? '';
	$now    = date('Y-m-d H:i:s');

	function jout($status, $msg, $extra = array()){ echo json_encode(array_merge(array('status'=>$status,'message'=>$msg), $extra)); exit; }
	function mpu_audit($connection, $target, $action, $details, $by, $now){
		$t=mysqli_real_escape_string($connection,$target); $a=mysqli_real_escape_string($connection,$action);
		$d=mysqli_real_escape_string($connection,json_encode($details)); $b=mysqli_real_escape_string($connection,$by);
		mysqli_query($connection,"INSERT INTO mpqms_user_audit(target_username,action,details,changed_by,changed_at) VALUES('$t','$a','$d','$b','$now')");
	}
	function mpu_admin_count($commondb, $exceptUser=null){
		$w = "system_id=9 AND access_level=1";
		if($exceptUser!==null){ $w .= " AND username<>'".mysqli_real_escape_string($commondb,$exceptUser)."'"; }
		return (int)mysqli_fetch_row(mysqli_query($commondb,"SELECT COUNT(*) FROM user_system_access_table WHERE $w"))[0];
	}

	if($uname===''){ jout('error','Username is required.'); }
	$unameE = mysqli_real_escape_string($commondb,$uname);
	$isSelf = (strcasecmp($uname,$me)===0);
	$roleValid = function($acl){ return in_array((int)$acl, array(1,2,7), true); };

	if($action==='grant'){
		$acl=(int)($_POST['access_level']??0); $ucat=(int)($_POST['user_category']??0);
		if(!$roleValid($acl)){ jout('error','Please choose a valid role.'); }
		if(mysqli_num_rows(mysqli_query($commondb,"SELECT 1 FROM login_table WHERE username='$unameE'"))==0){
			jout('error','No portal account exists with that username. It must be created in the central portal first.');
		}
		if(mysqli_num_rows(mysqli_query($commondb,"SELECT 1 FROM user_system_access_table WHERE username='$unameE' AND system_id=9"))>0){
			jout('error','This user already has MPQMS access — use "Edit Role" instead.');
		}
		mysqli_query($commondb,"INSERT INTO user_system_access_table(username,system_id,access_level,user_category,unit_access) VALUES('$unameE',9,$acl,$ucat,1)");
		mpu_audit($connection,$uname,'GRANT_ACCESS',array('access_level'=>$acl,'user_category'=>$ucat),$me,$now);
		jout('success','MPQMS access granted to '.$uname.'.');
	}
	else if($action==='role'){
		$acl=(int)($_POST['access_level']??0); $ucat=(int)($_POST['user_category']??0);
		if(!$roleValid($acl)){ jout('error','Please choose a valid role.'); }
		if(mysqli_num_rows(mysqli_query($commondb,"SELECT 1 FROM user_system_access_table WHERE username='$unameE' AND system_id=9"))==0){
			jout('error','This user has no MPQMS access to edit.');
		}
		if($isSelf && $acl!=1){ jout('error','You cannot remove your own Administrator role.'); }
		if($acl!=1 && mpu_admin_count($commondb,$uname)==0){ jout('error','This is the last Administrator — assign another admin first.'); }
		mysqli_query($commondb,"UPDATE user_system_access_table SET access_level=$acl,user_category=$ucat WHERE username='$unameE' AND system_id=9");
		mpu_audit($connection,$uname,'UPDATE_ROLE',array('access_level'=>$acl,'user_category'=>$ucat),$me,$now);
		jout('success','Role updated for '.$uname.'.');
	}
	else if($action==='revoke'){
		if($isSelf){ jout('error','You cannot revoke your own MPQMS access.'); }
		if(mysqli_num_rows(mysqli_query($commondb,"SELECT 1 FROM user_system_access_table WHERE username='$unameE' AND system_id=9"))==0){
			jout('error','This user has no MPQMS access.');
		}
		if(mpu_admin_count($commondb,$uname)==0){ jout('error','This is the last Administrator — assign another admin first.'); }
		mysqli_query($commondb,"DELETE FROM user_system_access_table WHERE username='$unameE' AND system_id=9");
		mpu_audit($connection,$uname,'REVOKE_ACCESS',array(),$me,$now);
		jout('success','MPQMS access revoked for '.$uname.'. The portal account itself is not deleted.');
	}
	else if($action==='resetpw'){
		// Limit to existing MPQMS users so an MPQMS admin can't reset arbitrary portal accounts.
		if(mysqli_num_rows(mysqli_query($commondb,"SELECT 1 FROM user_system_access_table WHERE username='$unameE' AND system_id=9"))==0){
			jout('error','Password reset is only allowed for users with MPQMS access.');
		}
		$temp = substr(bin2hex(random_bytes(8)),0,12);
		$tempE = mysqli_real_escape_string($commondb,$temp);
		mysqli_query($commondb,"UPDATE login_table SET password=md5('$tempE') WHERE username='$unameE'");
		mpu_audit($connection,$uname,'RESET_PASSWORD',array('scope'=>'portal-wide'),$me,$now);
		jout('success','Temporary password set for '.$uname.'. This is the PORTAL-WIDE password — share it securely; the user should change it after login.', array('temp'=>$temp));
	}
	jout('error','Unknown action.');
