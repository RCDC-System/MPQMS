<?php
/*
 * MPQMS — shared server-side validation guard.
 *
 * Rejects a submission BEFORE any INSERT/UPDATE when a mandatory field is missing,
 * mirroring the client-side `required` rules so validation cannot be bypassed by a
 * direct POST or with JavaScript disabled. It only guards ENTRY — it does not change
 * any business logic, SQL query, workflow, or field semantics. A value of "0"
 * (e.g. an Inactive status radio) counts as filled; only null/absent/blank is rejected.
 *
 * Response mirrors the handlers' existing conventions:
 *   - AJAX  -> {status:'error', message:'...'} JSON (what the AJAX submitters already expect)
 *   - non-AJAX -> a SweetAlert2 error then history.back() (SweetAlert is already loaded via
 *                 css-jquery.php on the non-AJAX branch of every handler).
 */
if (!function_exists('mpq_field_filled')) {

	function mpq_field_filled($v) {
		if (is_array($v)) {
			foreach ($v as $x) { if (trim((string)$x) !== '') { return true; } }
			return false;
		}
		return trim((string)$v) !== '';   // "0" is treated as filled
	}

	/**
	 * @param array $rules  either a simple list ['a','b'] or a name=>Label map ['a'=>'Field A']
	 * @return array missing field labels
	 */
	function mpq_missing($rules) {
		$missing = array();
		foreach ($rules as $name => $label) {
			if (is_int($name)) { $name = $label; }   // simple list entry
			$v = isset($_REQUEST[$name]) ? $_REQUEST[$name] : null;
			if ($v === null || !mpq_field_filled($v)) { $missing[] = $label; }
		}
		return $missing;
	}

	function mpq_fail($msg, $mpAjax, $backLink = '../dashboard/dashboard.php') {
		if ($mpAjax) {
			header('Content-Type: application/json');
			echo json_encode(array('status' => 'error', 'message' => $msg));
			exit;
		}
		// non-AJAX: SweetAlert2 is already loaded on the handler's non-AJAX branch.
		echo '<script>(function(){function go(){history.length>1?history.back():window.location=' . json_encode($backLink) . ';}'
		   . 'if(window.Swal){Swal.fire({icon:"error",text:' . json_encode($msg) . ',confirmButtonText:"Close"}).then(go);}else{alert(' . json_encode($msg) . ');go();}})();</script>';
		exit;
	}

	/** Guard: if any required field is missing, emit the standard error and exit. */
	function mpq_guard($rules, $mpAjax, $backLink = '../dashboard/dashboard.php') {
		$missing = mpq_missing($rules);
		if (!empty($missing)) {
			mpq_fail('Please complete all required fields: ' . implode(', ', $missing) . '.', $mpAjax, $backLink);
		}
	}

	/**
	 * Server-side role guard for POST handlers whose UI buttons are already role-gated.
	 * Rejects (JSON error for AJAX / SweetAlert-back otherwise) any user whose access_level
	 * is not in $allowedAcl, so a hidden button cannot be bypassed via direct POST / session
	 * manipulation. Mirrors the existing page guards (view.php / pdf_report.php / delete.php).
	 */
	function mpq_require_role($allowedAcl, $mpAjax, $msg = 'You are not authorised to perform this action.') {
		$acl = (int)($_SESSION['acl'] ?? 0);
		if (!in_array($acl, $allowedAcl, true)) {
			mpq_fail($msg, $mpAjax);
		}
	}

	/**
	 * CSRF guard for state-changing POST handlers. The token is minted per session in
	 * auth_ndtlis.php, surfaced as <meta name="csrf-token"> and attached to every jQuery
	 * AJAX request as X-CSRF-Token (dist/js/mpqms-validate.js). A cross-site forged POST
	 * cannot set that header, so it is rejected. Also accepts a `csrf` POST field as fallback.
	 */
	function mpq_csrf_check($mpAjax) {
		$sess = $_SESSION['csrf'] ?? '';
		$sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? ($_REQUEST['csrf'] ?? ''));
		if ($sess === '' || !is_string($sent) || !hash_equals($sess, $sent)) {
			mpq_fail('Security token missing or invalid. Please refresh the page and try again.', $mpAjax);
		}
	}

	/* =====================================================================
	 * CENTRALIZED RBAC — single authoritative permission matrix for MPQMS.
	 *
	 * Roles are keyed off the portal access level already resolved into the
	 * session (system_id 9), so this reuses the existing authentication/role
	 * infrastructure — it does NOT introduce a second auth system:
	 *     acl 1 = Administrator   (full CRUD)
	 *     acl 2 = RCDC Labs        (Create / Read / Update — NO Delete)
	 *     acl 7 = BFDA (DRA)       (Read only)
	 * Matrix:  Create = Update = {1,2}   Delete = {1}   Read = {1,2,7}
	 *
	 * Use mpq_can_*()/mpq_can() for UI visibility, and the mpq_require_*()
	 * enforcers in backend handlers so a hidden button, a hand-typed URL, or a
	 * forged AJAX/API call is rejected server-side (deny -> mpq_fail -> exit).
	 * ===================================================================== */
	function mpq_acl()        { return (int)($_SESSION['acl'] ?? 0); }
	function mpq_role_name()  { $a = mpq_acl(); return $a === 1 ? 'Administrator' : ($a === 2 ? 'RCDC Labs' : ($a === 7 ? 'BFDA (DRA)' : 'Guest')); }

	function mpq_can_read()   { return in_array(mpq_acl(), array(1, 2, 7), true); }   // all authenticated roles
	function mpq_can_create() { return in_array(mpq_acl(), array(1, 2), true); }       // Admin + RCDC
	function mpq_can_update() { return in_array(mpq_acl(), array(1, 2), true); }       // Admin + RCDC
	function mpq_can_delete() { return mpq_acl() === 1; }                              // Administrator ONLY

	/** Generic gate for UI/logic: mpq_can('create'|'read'|'update'|'delete'). */
	function mpq_can($action) {
		switch (strtolower((string)$action)) {
			case 'create': case 'add':  case 'new':    return mpq_can_create();
			case 'update': case 'edit':                return mpq_can_update();
			case 'delete': case 'remove':              return mpq_can_delete();
			case 'read':   case 'view': case 'list':   return mpq_can_read();
			default: return false;
		}
	}

	/* Backend enforcers — call at the top of a protected handler. On denial they
	 * emit the standard authorization response (JSON for AJAX / SweetAlert-back
	 * otherwise) and exit, so the operation never touches the database. */
	function mpq_require_create($mpAjax = false, $msg = 'You are not authorised to perform this action.') { if (!mpq_can_create()) { mpq_fail($msg, $mpAjax); } }
	function mpq_require_update($mpAjax = false, $msg = 'You are not authorised to perform this action.') { if (!mpq_can_update()) { mpq_fail($msg, $mpAjax); } }
	function mpq_require_delete($mpAjax = false, $msg = 'You are not authorised to perform this action.') { if (!mpq_can_delete()) { mpq_fail($msg, $mpAjax); } }
	function mpq_require_read($mpAjax = false,   $msg = 'You are not authorised to view this resource.')   { if (!mpq_can_read())   { mpq_fail($msg, $mpAjax); } }
}
