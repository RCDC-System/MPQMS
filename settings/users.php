<!-- Auth -->
<?php include_once("../config/auth_ndtlis.php"); ?>
<?php if($_SESSION['acl']!=1){ header("Location: ../dashboard/dashboard.php"); exit; } ?>
<?php include_once("../includes/header.php"); ?>
	<!-- DB --><?php include_once("../config/db_config.php"); ?>
	<!-- CSS --><?php include_once("../includes/css-jquery.php"); ?>
	<body class="hold-transition sidebar-mini layout-fixed">
		<div class="wrapper">
			<?php include_once("../includes/top_navigation.php"); ?>
			<?php include_once("../includes/main_navigation.php"); ?>
			<div class="content-wrapper">
				<div class="content-header">
				  <div class="container-fluid">
					<div class="row mb-2">
					  <div class="col-sm-6"><h1 class="m-0">User Management</h1></div>
					  <div class="col-sm-6"><ol class="breadcrumb float-sm-right">
						<li class="breadcrumb-item"><a href="../dashboard/dashboard.php">Dashboard</a></li>
						<li class="breadcrumb-item active">Users</li>
					  </ol></div>
					</div>
				  </div>
				</div>
				<section class="content">
				  <div class="container-fluid">
					<div class="card card-outline card-primary">
						<div class="card-header">
							<h3 class="card-title"><i class="fas fa-users text-muted"></i> &nbsp;<b>Users with MPQMS Access</b></h3>
							<div class="card-tools">
								<button id="addUserBtn" class="btn btn-sm bg-gradient-success"><i class="fas fa-user-plus"></i>&nbsp;Add MPQMS Access</button>
							</div>
						</div>
						<div class="card-body">
							<table id="usersTable" class="table table-hover table-striped" style="width:100%">
								<thead><tr><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th><th class="text-right">Actions</th></tr></thead>
								<tbody>
								<?php
									function mpu_role_label($acl,$uc){
										if($acl==1) return 'Administrator';
										if($acl==2 && $uc==18) return 'NDTL';
										if($acl==2 && $uc==19) return 'NMRL';
										if($acl==7) return 'BFDA / DRA';
										return 'ACL '.$acl;
									}
									$q = mysqli_query($commondb,"SELECT a.username,p.fullname,p.email_id,a.access_level,a.user_category FROM user_system_access_table a JOIN user_profile_table p ON a.username=p.username WHERE a.system_id=9 ORDER BY a.access_level,a.username");
									while($row = mysqli_fetch_assoc($q)){
										$u  = htmlspecialchars($row['username'], ENT_QUOTES);
										$fn = htmlspecialchars($row['fullname'] ?? '', ENT_QUOTES);
										$em = htmlspecialchars($row['email_id'] ?? '', ENT_QUOTES);
										$acl = (int)$row['access_level']; $uc = (int)$row['user_category'];
										$label = htmlspecialchars(mpu_role_label($acl,$uc));
										echo "<tr>
											<td>$u</td><td>$fn</td><td>$em</td>
											<td><span class='badge badge-info'>$label</span></td>
											<td class='text-right'>
												<button class='btn btn-xs btn-outline-primary mpu-edit mp-uaction' data-user=\"$u\" data-acl='$acl' data-uc='$uc' title='Edit Role'><i class='fas fa-user-edit'></i></button>
												<button class='btn btn-xs btn-outline-secondary mpu-reset mp-uaction' data-user=\"$u\" title='Reset Password'><i class='fas fa-key'></i></button>
												<button class='btn btn-xs btn-outline-danger mpu-revoke mp-uaction' data-user=\"$u\" title='Revoke MPQMS Access'><i class='fas fa-ban'></i></button>
											</td></tr>";
									}
								?>
								</tbody>
							</table>
						</div>
					</div>
				  </div>
				</section>
			</div>
			<?php include_once("../includes/footer.php"); ?>
		</div>

		<!-- Add / Edit Role modal -->
		<div class="modal fade" id="userModal" tabindex="-1" role="dialog" aria-hidden="true">
		  <div class="modal-dialog" role="document"><div class="modal-content">
			<form id="userForm">
			  <div class="modal-header"><h5 class="modal-title" id="userModalTitle">Add MPQMS Access</h5>
				<button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
			  <div class="modal-body">
				<div class="form-group">
					<label for="mpuUsername">Portal Username</label>
					<input type="text" class="form-control" id="mpuUsername" name="username" required autocomplete="off">
					<small class="form-text text-muted mpu-newhint">Must be an existing portal account.</small>
				</div>
				<div class="form-group">
					<label for="mpuRole">Role</label>
					<select class="form-control" id="mpuRole" name="role" required>
						<option value="">Select role</option>
						<option value="1:1">Administrator</option>
						<option value="2:18">NDTL</option>
						<option value="2:19">NMRL</option>
						<option value="7:99">BFDA / DRA</option>
					</select>
				</div>
			  </div>
			  <div class="modal-footer">
				<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
				<button type="submit" class="btn bg-gradient-success mpu-submit">Save</button>
			  </div>
			</form>
		  </div></div>
		</div>

		<script>
		$(function(){
			var dt = $('#usersTable').DataTable({ order:[[3,'asc'],[0,'asc']], pageLength:25 });
			var mode = 'grant';

			// Refresh ONLY the user table in place after an add / edit-role / revoke — no full-page
			// reload, no redirect. Re-fetches this same page in the background and swaps just the
			// table body, restoring the current search term and page. The rest of the screen, the
			// sidebar and scroll position are untouched. (New rows need server-computed fullname/
			// email, so a scoped table refresh is used rather than a client-only row edit.)
			function mpuReloadTable(){
				var search = dt.search();
				var pageIdx = dt.page();
				$.get(window.location.href, function(html){
					var fresh;
					try { fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('#usersTable tbody'); } catch(e){ fresh = null; }
					if(!fresh){ return; }
					dt.destroy();
					document.querySelector('#usersTable tbody').innerHTML = fresh.innerHTML;
					dt = $('#usersTable').DataTable({ order:[[3,'asc'],[0,'asc']], pageLength:25 });
					dt.search(search).draw(false);
					if(pageIdx < dt.page.info().pages){ dt.page(pageIdx).draw(false); }
				});
			}

			$('#addUserBtn').on('click', function(){
				mode='grant';
				$('#userModalTitle').text('Add MPQMS Access');
				$('#mpuUsername').val('').prop('readonly', false);
				$('.mpu-newhint').show();
				$('#mpuRole').val('');
				$('#userModal').modal('show');
			});
			$('#usersTable').on('click', '.mpu-edit', function(){
				mode='role';
				var u=$(this).data('user'), acl=$(this).data('acl'), uc=$(this).data('uc');
				$('#userModalTitle').text('Edit Role — '+u);
				$('#mpuUsername').val(u).prop('readonly', true);
				$('.mpu-newhint').hide();
				$('#mpuRole').val(acl+':'+uc);
				$('#userModal').modal('show');
			});
			$('#userForm').on('submit', function(e){
				e.preventDefault();
				var role = ($('#mpuRole').val()||'').split(':');
				if(role.length!==2){ Swal.fire({icon:'error',text:'Please select a role.'}); return; }
				$('.mpu-submit').prop('disabled', true);
				$.post('user_action.php', { action:mode, username:$.trim($('#mpuUsername').val()), access_level:role[0], user_category:role[1] }, function(res){
					$('.mpu-submit').prop('disabled', false);
					if(res && res.status==='success'){ $('#userModal').modal('hide'); mpuReloadTable(); Swal.fire({icon:'success',text:res.message,timer:1600,showConfirmButton:false}); }
					else { Swal.fire({icon:'error',text:(res&&res.message)||'Failed.'}); }
				},'json').fail(function(){ $('.mpu-submit').prop('disabled', false); Swal.fire({icon:'error',text:'Request failed.'}); });
			});
			$('#usersTable').on('click', '.mpu-reset', function(){
				var u=$(this).data('user');
				Swal.fire({ title:'Reset password for '+u+'?', html:'This sets a new <b>portal-wide</b> temporary password.', icon:'warning', showCancelButton:true, confirmButtonText:'Reset' })
				.then(function(r){ if(!r.isConfirmed) return;
					$.post('user_action.php', { action:'resetpw', username:u }, function(res){
						if(res && res.status==='success'){ Swal.fire({icon:'success', title:'Temporary Password', html:res.message+'<br><br><code style="font-size:1.2rem">'+$('<div>').text(res.temp).html()+'</code>'}); }
						else { Swal.fire({icon:'error',text:(res&&res.message)||'Failed.'}); }
					},'json').fail(function(){ Swal.fire({icon:'error',text:'Request failed.'}); });
				});
			});
			$('#usersTable').on('click', '.mpu-revoke', function(){
				var u=$(this).data('user');
				Swal.fire({ title:'Revoke MPQMS access for '+u+'?', html:'The portal account is <b>not</b> deleted — only MPQMS access is removed.', icon:'warning', showCancelButton:true, confirmButtonColor:'#d33', confirmButtonText:'Revoke' })
				.then(function(r){ if(!r.isConfirmed) return;
					$.post('user_action.php', { action:'revoke', username:u }, function(res){
						if(res && res.status==='success'){ mpuReloadTable(); Swal.fire({icon:'success',text:res.message,timer:1800,showConfirmButton:false}); }
						else { Swal.fire({icon:'error',text:(res&&res.message)||'Failed.'}); }
					},'json').fail(function(){ Swal.fire({icon:'error',text:'Request failed.'}); });
				});
			});
		});
		</script>
	</body>
</html>
